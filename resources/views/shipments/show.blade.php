<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-2xl text-gray-800 tracking-tight">
                Shipment Details: <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-blue-500">{{ $shipment->tracking_number }}</span>
            </h2>
            <a href="/shipments" class="bg-white text-gray-700 px-5 py-2 rounded-full shadow-sm border border-gray-200 hover:bg-gray-50 hover:shadow-md transition-all duration-300 text-sm font-bold flex items-center gap-2">
                &larr; Back to List
            </a>
        </div>
    </x-slot>

    <!-- Memanggil CSS Leaflet untuk Peta -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        #route-map { height: 420px; width: 100%; border-radius: 1.25rem; z-index: 1; }
        .plane-marker { font-size: 28px; text-shadow: 0px 4px 10px rgba(79, 70, 229, 0.6); animation: float 3s ease-in-out infinite; }
        @keyframes float { 0% { transform: translateY(0px) scale(1); } 50% { transform: translateY(-8px) scale(1.1); } 100% { transform: translateY(0px) scale(1); } }
        .distance-label {
            background: linear-gradient(to right, #4f46e5, #3b82f6) !important; color: white !important; border: none !important;
            border-radius: 12px !important; font-size: 13px; font-weight: bold; box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.4) !important;
            padding: 6px 12px !important;
        }
        .distance-label::before { border-bottom-color: #4f46e5 !important; }
    </style>

    <div class="py-10 bg-gray-50/50 min-h-screen">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-8">

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-6 py-4 rounded-2xl font-bold shadow-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl font-bold shadow-sm">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- SECTION 1: Peta Pelacakan Rute -->
            <div class="bg-white/80 backdrop-blur-xl overflow-hidden shadow-xl shadow-indigo-100/40 sm:rounded-[2rem] p-2 border border-white hover:shadow-2xl transition-shadow duration-500 relative">
                <div class="absolute top-6 left-8 z-10 bg-white/90 backdrop-blur px-4 py-2 rounded-2xl shadow-lg border border-gray-100">
                    <h3 class="text-sm font-black text-gray-800 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Live Tracking
                    </h3>
                </div>
                <div class="ring-4 ring-indigo-50/50 rounded-[1.25rem] relative overflow-hidden">
                    <div id="route-map"></div>
                </div>
            </div>

            <!-- SECTION 1.5: NOTIFIKASI EXCEPTION -->
            @if(!empty($shipment->exception_note))
            <div class="bg-red-500/10 backdrop-blur-md border border-red-200 p-6 rounded-3xl shadow-lg shadow-red-500/10">
                <div class="flex items-start">
                    <div class="flex-shrink-0 bg-red-100 p-2 rounded-full">
                        <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-sm font-black text-red-700 uppercase tracking-widest">Exception Alert</h3>
                        <div class="mt-1 text-base text-red-800 font-semibold">
                            <p>{{ $shipment->exception_note }}</p>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- SECTION 2: Data Status, Current Location & ETA -->
            <div class="bg-gradient-to-br from-white to-indigo-50/40 backdrop-blur-lg overflow-hidden shadow-xl shadow-indigo-100/50 sm:rounded-[2rem] p-8 border border-white transition-all duration-500">
                <h3 class="text-lg font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-indigo-800 to-blue-600 mb-6 border-b border-indigo-100 pb-3">Shipment Information</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Kolom Kiri -->
                    <div class="space-y-6">
                        <div class="flex flex-wrap gap-6">
                            <div>
                                <span class="text-indigo-400 text-xs font-black uppercase tracking-widest">Current Status</span>
                                <p class="mt-2">
                                    <span class="bg-gradient-to-r from-indigo-500 to-blue-500 text-white shadow-lg shadow-indigo-500/40 py-2 px-6 rounded-full text-sm font-bold tracking-wide ring-2 ring-white inline-block">
                                        {{ $shipment->status }}
                                    </span>
                                </p>
                            </div>
                            <div>
                                <span class="text-indigo-400 text-xs font-black uppercase tracking-widest">Current Location</span>
                                <p class="mt-2 font-black text-gray-800 text-base">
                                    {{ $shipment->current_location ?? ($shipment->origin->name ?? 'Unknown') }}
                                </p>
                            </div>
                        </div>

                        <div class="bg-white/60 p-4 rounded-2xl shadow-sm border border-gray-100">
                            <span class="text-gray-400 text-xs font-bold uppercase tracking-wider">Route</span>
                            <p class="font-black text-gray-800 text-lg mt-1 flex items-center gap-2 flex-wrap">
                                {{ $shipment->origin->name ?? 'Unknown' }}
                                <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                {{ $shipment->destination->name ?? 'Unknown' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-gray-400 text-xs font-bold uppercase tracking-wider">Carrier</span>
                                <p class="font-bold text-gray-800 mt-1">{{ $shipment->carrier->name ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-gray-400 text-xs font-bold uppercase tracking-wider">Cargo Weight</span>
                                <p class="font-bold text-gray-800 mt-1">{{ $shipment->cargo_type }} ({{ $shipment->weight }} Kg)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan (Timeline & ETA) -->
                    <div class="bg-white/80 backdrop-blur-sm p-6 rounded-[1.5rem] border border-indigo-50 shadow-sm relative overflow-hidden flex flex-col justify-center">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-400/10 rounded-full -mr-10 -mt-10 blur-2xl"></div>
                        <h4 class="font-bold text-indigo-900 uppercase text-xs tracking-widest border-b border-indigo-50 pb-3 mb-4">Schedule & ETA / Delay Analysis</h4>

                        <div class="space-y-3">
                            <div class="flex justify-between items-center bg-gray-50/50 p-3 rounded-xl">
                                <span class="text-gray-500 text-xs font-bold uppercase tracking-wider">Departure</span>
                                <p class="font-bold text-gray-700 text-sm">{{ \Carbon\Carbon::parse($shipment->expected_departure)->format('d M Y, H:i') }}</p>
                            </div>
                            <div class="flex justify-between items-center bg-emerald-50/50 p-3 rounded-xl border border-emerald-100">
                                <span class="text-emerald-600 text-xs font-bold uppercase tracking-wider">Expected Arrival</span>
                                <p class="font-black text-emerald-600 text-base">{{ \Carbon\Carbon::parse($shipment->expected_arrival)->format('d M Y, H:i') }}</p>
                            </div>
                            <div class="flex justify-between items-center bg-blue-50/60 p-3 rounded-xl border border-blue-100">
                                <span class="text-blue-600 text-xs font-bold uppercase tracking-wider">Estimated Arrival (ETA)</span>
                                <p class="font-bold text-blue-800 text-sm">
                                    {{ $shipment->estimated_arrival ? \Carbon\Carbon::parse($shipment->estimated_arrival)->format('d M Y, H:i') : 'Belum diatur' }}
                                </p>
                            </div>
                            @php
                                $etaStatus = $etaAnalysis['status'] ?? 'UNKNOWN';
                                $etaBg = $etaStatus === 'DELAYED' ? 'bg-red-50 border-red-200 text-red-700' : ($etaStatus === 'ON_TIME' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-gray-50 border-gray-200 text-gray-600');
                            @endphp
                            <div class="p-3 rounded-xl border {{ $etaBg }}">
                                <div class="flex justify-between items-center text-xs font-black uppercase tracking-wider">
                                    <span>ETA Status: {{ $etaStatus }}</span>
                                    @if(($etaAnalysis['severity'] ?? 'NONE') !== 'NONE')
                                        <span>Severity: {{ $etaAnalysis['severity'] }} ({{ $etaAnalysis['delay_hours'] }} jam)</span>
                                    @endif
                                </div>
                                <p class="text-xs font-semibold mt-1">{{ $etaAnalysis['message'] ?? '' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2.5: PANEL ADMIN / OPERATOR (Update Tracking & Log Exception) -->
            @if(Auth::user()->role !== 'customer')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Update Tracking Event & Lifecycle -->
                <div class="bg-white rounded-[2rem] shadow-lg border border-gray-100 p-6">
                    <h3 class="text-base font-black text-blue-950 mb-4">Update Status & Tambah Tracking Event</h3>
                    @if(!empty($allowedNextStatuses))
                    <form action="{{ route('shipments.tracking.store', $shipment) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-black uppercase text-gray-500 mb-1">Status Berikutnya (Lifecycle)</label>
                            <select name="status" class="w-full border-gray-200 rounded-xl text-sm font-bold" required>
                                @foreach($allowedNextStatuses as $nextStatus)
                                    <option value="{{ $nextStatus }}">{{ $nextStatus }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-gray-500 mb-1">Lokasi Saat Ini (Current Location)</label>
                            <input type="text" name="location_name" required placeholder="Contoh: Changi Airport (SIN) - Transit" class="w-full border-gray-200 rounded-xl text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-black uppercase text-gray-500 mb-1">Latitude (Opsional)</label>
                                <input type="number" step="any" name="latitude" placeholder="1.3644" class="w-full border-gray-200 rounded-xl text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-black uppercase text-gray-500 mb-1">Longitude (Opsional)</label>
                                <input type="number" step="any" name="longitude" placeholder="103.9915" class="w-full border-gray-200 rounded-xl text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-gray-500 mb-1">Keterangan Event</label>
                            <input type="text" name="description" placeholder="Barang sedang transit di hub bandara..." class="w-full border-gray-200 rounded-xl text-sm">
                        </div>
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-black py-2.5 rounded-xl text-sm transition">
                            Simpan Tracking Event
                        </button>
                    </form>
                    @else
                        <p class="text-sm font-bold text-gray-500 bg-gray-50 p-4 rounded-xl">
                            Pengiriman berstatus final (<strong>{{ $shipment->status }}</strong>). Transisi status lanjutan tidak diizinkan oleh aturan bisnis.
                        </p>
                    @endif
                </div>

                <!-- Catat Exception Terstruktur -->
                <div class="bg-white rounded-[2rem] shadow-lg border border-gray-100 p-6">
                    <h3 class="text-base font-black text-red-700 mb-4">Catat Shipment Exception</h3>
                    <form action="{{ route('shipments.exceptions.store', $shipment) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-black uppercase text-gray-500 mb-1">Tipe Kendala</label>
                                <select name="type" class="w-full border-gray-200 rounded-xl text-sm font-bold" required>
                                    <option value="CUSTOMS_HOLD">CUSTOMS_HOLD</option>
                                    <option value="WEATHER_DELAY">WEATHER_DELAY</option>
                                    <option value="PORT_CONGESTION">PORT_CONGESTION</option>
                                    <option value="DAMAGED">DAMAGED</option>
                                    <option value="MISROUTED">MISROUTED</option>
                                    <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-black uppercase text-gray-500 mb-1">Severity</label>
                                <select name="severity" class="w-full border-gray-200 rounded-xl text-sm font-bold" required>
                                    <option value="LOW">LOW</option>
                                    <option value="MEDIUM">MEDIUM</option>
                                    <option value="HIGH">HIGH</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-gray-500 mb-1">Deskripsi Masalah</label>
                            <input type="text" name="description" required placeholder="Contoh: Pemeriksaan dokumen bea cukai" class="w-full border-gray-200 rounded-xl text-sm">
                        </div>
                        <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-black py-2.5 rounded-xl text-sm transition">
                            Catat Exception
                        </button>
                    </form>
                </div>
            </div>
            @endif

            <!-- SECTION 2.75: Daftar Structured Exceptions -->
            @if($shipment->exceptions->isNotEmpty())
            <div class="bg-white/90 rounded-[2rem] shadow-lg border border-red-100 p-8">
                <h3 class="text-lg font-extrabold text-red-700 mb-4">Daftar Exceptions (Kendala Pengiriman)</h3>
                <div class="space-y-3">
                    @foreach($shipment->exceptions as $ex)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-2xl border border-red-100 bg-red-50/40">
                        <div>
                            <div class="flex flex-wrap gap-2 items-center mb-1">
                                <span class="px-3 py-1 rounded-full text-xs font-black bg-red-100 text-red-800">{{ $ex->type }}</span>
                                <span class="px-3 py-1 rounded-full text-xs font-black bg-amber-100 text-amber-800">Severity: {{ $ex->severity }}</span>
                                <span class="px-3 py-1 rounded-full text-xs font-black {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-800' }}">Status: {{ $ex->status }}</span>
                            </div>
                            <p class="text-sm font-bold text-gray-800">{{ $ex->description }}</p>
                            <p class="text-xs text-gray-500 mt-1">
                                Dicatat: {{ $ex->created_at->format('d M Y, H:i') }}
                                @if($ex->resolved_at)
                                    • Diselesaikan: {{ $ex->resolved_at->format('d M Y, H:i') }}
                                @endif
                            </p>
                        </div>
                        @if(Auth::user()->role !== 'customer' && $ex->status !== 'RESOLVED')
                        <form action="{{ route('exceptions.update', $ex) }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="border-gray-200 rounded-xl text-xs font-bold">
                                <option value="INVESTIGATING" {{ $ex->status === 'INVESTIGATING' ? 'selected' : '' }}>INVESTIGATING</option>
                                <option value="RESOLVED">RESOLVED</option>
                            </select>
                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-xl text-xs font-black hover:bg-blue-700">Update</button>
                        </form>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- SECTION 3: Riwayat Pelacakan Kronologis -->
            <div class="bg-white/90 backdrop-blur-lg overflow-hidden shadow-xl shadow-gray-200/50 sm:rounded-[2rem] p-8 border border-white">
                <h3 class="text-lg font-extrabold text-gray-800 mb-8 pb-2">Tracking History (Kronologis)</h3>

                <div class="relative ml-3 md:ml-4 space-y-8 my-4 border-l-4 border-transparent" style="border-image: linear-gradient(to bottom, #4f46e5, #e5e7eb) 1;">
                    @forelse($shipment->trackingEvents->reverse() as $event)
                    <div class="relative pl-8 group">
                        <div class="absolute -left-[11px] top-1.5 w-4 h-4 {{ $loop->first ? 'bg-indigo-600 ring-4 ring-indigo-100' : 'bg-gray-300 ring-4 ring-white' }} rounded-full"></div>
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start bg-white hover:bg-gray-50 p-4 rounded-2xl transition-colors duration-300 -mt-3 border border-gray-100">
                            <div>
                                <h4 class="text-base font-black text-gray-900">{{ $event->status }}</h4>
                                <p class="text-sm font-bold text-indigo-700 mt-0.5">{{ $event->location_name ?? 'Unknown Location' }}</p>
                                @if($event->description)
                                    <p class="text-sm text-gray-600 mt-1">{{ $event->description }}</p>
                                @endif
                                <p class="text-xs text-gray-400 mt-2 font-medium">
                                    Oleh: {{ $event->creator->name ?? 'System' }}
                                </p>
                            </div>
                            <div class="text-sm font-bold text-indigo-600 mt-3 sm:mt-0 whitespace-nowrap bg-indigo-50/80 px-4 py-1.5 rounded-full border border-indigo-100 shadow-sm">
                                {{ $event->created_at->format('d M Y, H:i') }}
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="relative pl-8">
                        <div class="absolute -left-[11px] top-1.5 w-4 h-4 bg-indigo-600 rounded-full ring-4 ring-indigo-100"></div>
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start bg-white p-4 rounded-2xl -mt-3 border border-gray-100">
                            <div>
                                <h4 class="text-base font-black text-gray-900">{{ $shipment->status }}</h4>
                                <p class="text-sm text-gray-600 mt-1">{{ $shipment->origin->name ?? 'Unknown' }} &rarr; {{ $shipment->destination->name ?? 'Unknown' }}</p>
                            </div>
                            <div class="text-sm font-bold text-indigo-600 mt-3 sm:mt-0 whitespace-nowrap bg-indigo-50/80 px-4 py-1.5 rounded-full border border-indigo-100">
                                {{ $shipment->created_at->format('d M Y, H:i') }}
                            </div>
                        </div>
                    </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- Script jQuery & Leaflet -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        $(document).ready(function() {
            var rawOrigin = "{!! addslashes($shipment->origin->name ?? '') !!}";
            var rawDest = "{!! addslashes($shipment->destination->name ?? '') !!}";

            var originName = rawOrigin ? rawOrigin.split(' (')[0] : '';
            var destName = rawDest ? rawDest.split(' (')[0] : '';

            var originCoordsPreset = @json($shipment->origin && $shipment->origin->latitude && $shipment->origin->longitude ? [(float) $shipment->origin->latitude, (float) $shipment->origin->longitude] : null);
            var destCoordsPreset = @json($shipment->destination && $shipment->destination->latitude && $shipment->destination->longitude ? [(float) $shipment->destination->latitude, (float) $shipment->destination->longitude] : null);
            var trackingPoints = @json($shipment->trackingEvents->map(fn ($ev) => [
                'status' => $ev->status,
                'location' => $ev->location_name,
                'lat' => $ev->latitude ? (float) $ev->latitude : null,
                'lng' => $ev->longitude ? (float) $ev->longitude : null,
            ])->values());

            var map = L.map('route-map').setView([20.0, 0.0], 2);
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri &mdash; Source: Esri, TomTom, 2012'
            }).addTo(map);

            var originLatLng = originCoordsPreset;
            var destLatLng = destCoordsPreset;
            var flightLine = null;
            var planeMarker = null;

            function drawRoute() {
                if (flightLine) map.removeLayer(flightLine);
                if (planeMarker) map.removeLayer(planeMarker);

                if (originLatLng && destLatLng) {
                    var path = [originLatLng];
                    trackingPoints.forEach(function(pt) {
                        if (pt.lat !== null && pt.lng !== null) {
                            path.push([pt.lat, pt.lng]);
                        }
                    });
                    path.push(destLatLng);

                    flightLine = L.polyline(path, {
                        color: '#4f46e5', weight: 4, dashArray: '10, 15', opacity: 0.8
                    }).addTo(map);

                    var distanceMeters = map.distance(L.latLng(originLatLng), L.latLng(destLatLng));
                    var distanceKm = (distanceMeters / 1000).toLocaleString('en-US', { maximumFractionDigits: 0 });

                    var midLat = (originLatLng[0] + destLatLng[0]) / 2;
                    var midLng = (originLatLng[1] + destLatLng[1]) / 2;

                    planeMarker = L.marker([midLat, midLng], {
                        icon: L.divIcon({ className: 'plane-marker', html: '<div>✈️</div>', iconSize: [30, 30], iconAnchor: [15, 15] })
                    }).addTo(map);

                    planeMarker.bindTooltip(
                        "<div class='text-center'><span class='text-white/80 text-[10px] tracking-widest uppercase'>Flight Distance</span><br/><span class='font-black text-lg shadow-sm'>" + distanceKm + " km</span></div>",
                        { permanent: true, direction: 'bottom', className: 'distance-label', offset: [0, 5] }
                    ).openTooltip();

                    map.fitBounds(flightLine.getBounds(), { padding: [50, 50] });
                }
            }

            // Plot tracking points that already have coordinates
            trackingPoints.forEach(function(pt) {
                if (pt.lat !== null && pt.lng !== null) {
                    L.circleMarker([pt.lat, pt.lng], {
                        radius: 7, color: '#f59e0b', fillColor: '#fbbf24', fillOpacity: 0.9
                    }).addTo(map).bindPopup('<b>Tracking Point (' + pt.status + '):</b><br>' + (pt.location || ''));
                } else if (pt.location) {
                    $.getJSON('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(pt.location.split(' (')[0]), function(data) {
                        if (data && data.length > 0) {
                            L.circleMarker([parseFloat(data[0].lat), parseFloat(data[0].lon)], {
                                radius: 7, color: '#f59e0b', fillColor: '#fbbf24', fillOpacity: 0.9
                            }).addTo(map).bindPopup('<b>Tracking Point (' + pt.status + '):</b><br>' + pt.location);
                        }
                    });
                }
            });

            if (originLatLng) {
                L.marker(originLatLng).addTo(map).bindPopup(`<div class="font-bold text-indigo-700">Origin:</div>${originName}`);
                drawRoute();
            } else if (originName) {
                $.getJSON('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(originName), function(data) {
                    if (data && data.length > 0) {
                        originLatLng = [parseFloat(data[0].lat), parseFloat(data[0].lon)];
                        L.marker(originLatLng).addTo(map).bindPopup(`<div class="font-bold text-indigo-700">Origin:</div>${originName}`).openPopup();
                        drawRoute();
                    }
                });
            }

            if (destLatLng) {
                L.marker(destLatLng).addTo(map).bindPopup(`<div class="font-bold text-indigo-700">Destination:</div>${destName}`);
                drawRoute();
            } else if (destName) {
                $.getJSON('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(destName), function(data) {
                    if (data && data.length > 0) {
                        destLatLng = [parseFloat(data[0].lat), parseFloat(data[0].lon)];
                        L.marker(destLatLng).addTo(map).bindPopup(`<div class="font-bold text-indigo-700">Destination:</div>${destName}`).openPopup();
                        drawRoute();
                    }
                });
            }
        });
    </script>
</x-app-layout>
