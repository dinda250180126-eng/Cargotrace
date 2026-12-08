@php
    $isEn = app()->getLocale() === 'en';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $isEn ? 'Track Shipment - CargoTrace' : 'Lacak Pengiriman - CargoTrace' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { font-family: 'Nunito', ui-sans-serif, system-ui, sans-serif; }
        #public-route-map { height: 340px; width: 100%; border-radius: 1.25rem; z-index: 1; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-b from-sky-50 via-slate-50 to-white flex flex-col">

    <!-- Header Corporate Blue Gradient (Khas CargoTrace) -->
    <header class="bg-gradient-to-r from-blue-950 via-blue-800 to-sky-700 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('track.public') }}" class="flex items-center gap-3 font-black text-lg tracking-tight">
                <span class="w-9 h-9 rounded-full bg-white/15 backdrop-blur border border-white/25 flex items-center justify-center text-base">✈️</span>
                <div>
                    <span class="block leading-none">CargoTrace</span>
                    <span class="text-[10px] font-bold text-sky-200 tracking-widest uppercase">Air Cargo Portal</span>
                </div>
            </a>

            <div class="flex items-center gap-3">
                <div class="inline-flex rounded-full bg-white/15 p-1 text-xs font-black border border-white/20">
                    <a href="{{ route('lang.switch', 'id') }}"
                       class="px-3 py-1 rounded-full transition {{ !$isEn ? 'bg-white text-blue-900 shadow-sm' : 'text-white/80 hover:text-white' }}">
                        ID
                    </a>
                    <a href="{{ route('lang.switch', 'en') }}"
                       class="px-3 py-1 rounded-full transition {{ $isEn ? 'bg-white text-blue-900 shadow-sm' : 'text-white/80 hover:text-white' }}">
                        EN
                    </a>
                </div>

                @auth
                    <a href="{{ route('dashboard') }}" class="bg-white text-blue-900 hover:bg-sky-50 font-black text-xs px-4 py-2 rounded-full shadow transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="bg-white text-blue-900 hover:bg-sky-50 font-black text-xs px-4 py-2 rounded-full shadow transition">
                        {{ $isEn ? 'Sign In' : 'Masuk Sistem' }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

        <!-- Hero / Search Bar (Kompak di atas agar hasil pelacakan langsung terlihat tanpa scroll jauh) -->
        <section class="relative overflow-hidden rounded-[2rem] bg-gradient-to-r from-blue-900 via-blue-800 to-indigo-800 text-white shadow-2xl shadow-blue-900/20 p-6 sm:p-10">
            <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-sky-400/20 blur-2xl"></div>
            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex items-center gap-2 text-[11px] font-black uppercase tracking-widest bg-white/15 px-3 py-1 rounded-full mb-3">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ $isEn ? 'Live Global Air Cargo Tracking' : 'Pelacakan Kargo Udara Global Real-Time' }}
                </span>
                <h1 class="text-2xl sm:text-4xl font-black tracking-tight">
                    {{ $isEn ? 'Track Your International Shipment' : 'Lacak Pengiriman Kargo Internasional Anda' }}
                </h1>
                <p class="text-sky-100 text-xs sm:text-sm mt-1.5 mb-5">
                    {{ $isEn ? 'Enter your airway bill / tracking number to inspect route, ETA delay, and live history.' : 'Masukkan nomor resi untuk melihat posisi terkini, analisis ETA, peta rute, dan riwayat perjalanan.' }}
                </p>

                <form action="{{ route('track.public') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                    <input type="text" name="tracking_number" value="{{ $trackingNumber }}" required
                           placeholder="{{ $isEn ? 'Enter tracking number (e.g. CARGO-KR-001)' : 'Masukkan nomor resi (contoh: CARGO-KR-001)' }}"
                           class="flex-1 bg-white text-slate-900 placeholder-slate-400 rounded-full px-6 py-3.5 text-sm font-black tracking-wide shadow-inner focus:outline-none focus:ring-4 focus:ring-sky-300/50">
                    <button type="submit"
                            class="bg-sky-400 hover:bg-sky-300 text-blue-950 font-black text-xs sm:text-sm tracking-wider uppercase px-8 py-3.5 rounded-full shadow-lg transition whitespace-nowrap">
                        {{ $isEn ? 'Track Shipment' : 'Lacak Pengiriman' }}
                    </button>
                </form>

                <!-- Tombol Cepat Contoh Resi -->
                <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-sky-100">
                    <span class="font-bold">{{ $isEn ? 'Try sample:' : 'Coba resi:' }}</span>
                    <a href="{{ route('track.public', ['tracking_number' => 'CARGO-KR-001']) }}" class="bg-white/15 hover:bg-white/25 px-3 py-1 rounded-full font-black transition">CARGO-KR-001</a>
                    <a href="{{ route('track.public', ['tracking_number' => 'CARGO-ID-002']) }}" class="bg-white/15 hover:bg-white/25 px-3 py-1 rounded-full font-black transition">CARGO-ID-002</a>
                </div>
            </div>
        </section>

        @if($notFound)
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl px-6 py-4 font-bold text-sm shadow-sm">
                {{ $isEn ? "Tracking number '{$trackingNumber}' was not found." : "Nomor resi '{$trackingNumber}' tidak ditemukan. Pastikan penulisan nomor resi sudah benar." }}
            </div>
        @endif

        <!-- Hasil Pelacakan Publik (Langsung tampil jelas di layar) -->
        @if($shipment)
        <section id="track-result" class="space-y-6">
            <div class="bg-white rounded-[2rem] shadow-xl shadow-slate-200/60 border border-slate-100 p-6 sm:p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-5 mb-6">
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-400">{{ $isEn ? 'Tracking Number' : 'Nomor Resi' }}</p>
                        <h2 class="text-2xl sm:text-3xl font-black text-blue-950">{{ $shipment->tracking_number }}</h2>
                        <p class="text-xs font-bold text-slate-500 mt-1">{{ $shipment->cargo_type }} • {{ $shipment->weight }} Kg</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center px-5 py-2 rounded-full text-xs font-black bg-blue-600 text-white shadow">
                            {{ $shipment->status }}
                        </span>
                    </div>
                </div>

                <!-- 3 Kartu Ringkasan Rute -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-sky-50/70 p-4 rounded-2xl border border-sky-100">
                        <p class="text-[11px] font-black uppercase text-sky-700">{{ $isEn ? 'Origin Airport' : 'Bandara Asal' }}</p>
                        <p class="font-black text-slate-900 text-sm mt-1">{{ $shipment->origin->name ?? '-' }}</p>
                    </div>
                    <div class="bg-blue-50/80 p-4 rounded-2xl border border-blue-200">
                        <p class="text-[11px] font-black uppercase text-blue-700">{{ $isEn ? 'Current Location' : 'Lokasi Terkini' }}</p>
                        <p class="font-black text-blue-950 text-sm mt-1">{{ $shipment->current_location ?? ($shipment->origin->name ?? '-') }}</p>
                    </div>
                    <div class="bg-emerald-50/70 p-4 rounded-2xl border border-emerald-100">
                        <p class="text-[11px] font-black uppercase text-emerald-700">{{ $isEn ? 'Destination Airport' : 'Bandara Tujuan' }}</p>
                        <p class="font-black text-slate-900 text-sm mt-1">{{ $shipment->destination->name ?? '-' }}</p>
                    </div>
                </div>

                <!-- Jadwal & ETA -->
                @if($etaAnalysis)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <p class="text-[11px] font-black uppercase text-slate-400">{{ $isEn ? 'Departure' : 'Berangkat' }}</p>
                        <p class="font-bold text-slate-800 text-sm mt-1">{{ \Carbon\Carbon::parse($shipment->expected_departure)->format('d M Y, H:i') }}</p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <p class="text-[11px] font-black uppercase text-slate-400">{{ $isEn ? 'Expected Arrival' : 'Jadwal Tiba' }}</p>
                        <p class="font-bold text-slate-800 text-sm mt-1">{{ \Carbon\Carbon::parse($shipment->expected_arrival)->format('d M Y, H:i') }}</p>
                    </div>
                    <div class="p-4 rounded-2xl border {{ ($etaAnalysis['status'] ?? '') === 'DELAYED' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' }}">
                        <p class="text-[11px] font-black uppercase tracking-wider">
                            ETA: {{ $etaAnalysis['status'] }}
                            @if(($etaAnalysis['severity'] ?? 'NONE') !== 'NONE')
                                ({{ $etaAnalysis['severity'] }} • {{ $etaAnalysis['delay_hours'] }}h)
                            @endif
                        </p>
                        <p class="text-xs font-bold mt-1">{{ $etaAnalysis['message'] }}</p>
                    </div>
                </div>
                @endif

                @if($shipment->exceptions->isNotEmpty())
                <div class="mb-6 bg-red-50/70 border border-red-200 rounded-2xl p-4 space-y-2">
                    <p class="text-xs font-black uppercase text-red-700">{{ $isEn ? 'Active Shipment Exceptions' : 'Catatan Kendala Pengiriman' }}</p>
                    @foreach($shipment->exceptions as $ex)
                        <div class="text-xs font-bold text-red-900 flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-red-200/80">{{ $ex->type }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-200/80 text-amber-900">{{ $ex->severity }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-white border border-red-200">{{ $ex->status }}</span>
                            <span>{{ $ex->description }}</span>
                        </div>
                    @endforeach
                </div>
                @endif

                <!-- Peta & Riwayat Berdampingan di Desktop -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-wider text-blue-950 mb-3">{{ $isEn ? 'Live Route Map' : 'Peta Rute Penerbangan' }}</h3>
                        <div id="public-route-map" class="border border-slate-200 shadow-inner"></div>
                    </div>

                    <div>
                        <h3 class="text-sm font-black uppercase tracking-wider text-blue-950 mb-3">{{ $isEn ? 'Chronological Tracking History' : 'Riwayat Perjalanan (Kronologis)' }}</h3>
                        <div class="space-y-3 border-l-4 border-blue-600 pl-4 ml-1">
                            @forelse($shipment->trackingEvents->reverse() as $event)
                                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 flex flex-col sm:flex-row sm:justify-between gap-2">
                                    <div>
                                        <p class="font-black text-blue-950 text-sm">{{ $event->status }}</p>
                                        <p class="text-xs font-bold text-blue-700">{{ $event->location_name ?? '-' }}</p>
                                        @if($event->description)
                                            <p class="text-xs text-slate-600 mt-1">{{ $event->description }}</p>
                                        @endif
                                    </div>
                                    <span class="text-xs font-bold text-slate-500 whitespace-nowrap">
                                        {{ $event->created_at->format('d M Y, H:i') }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-xs font-bold text-slate-400">{{ $isEn ? 'No tracking events recorded yet.' : 'Belum ada riwayat pelacakan.' }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @endif

    </main>

    <footer class="text-center py-5 text-xs text-slate-400 font-semibold border-t border-slate-100">
        CargoTrace — Corporate Air Logistics &amp; Shipment Visibility Platform
    </footer>

    @if($shipment)
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        $(document).ready(function() {
            var originCoords = @json($originCoordsPreset);
            var destCoords = @json($destCoordsPreset);
            var trackingPoints = @json($trackingPoints);
            var originName = @json($shipment->origin->name ?? '');
            var destName = @json($shipment->destination->name ?? '');

            var map = L.map('public-route-map').setView([20.0, 0.0], 2);
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri'
            }).addTo(map);

            function drawPublicRoute() {
                if (originCoords && destCoords) {
                    var path = [originCoords];
                    trackingPoints.forEach(function(pt) {
                        if (pt.lat !== null && pt.lng !== null) path.push([pt.lat, pt.lng]);
                    });
                    path.push(destCoords);
                    var line = L.polyline(path, { color: '#1d4ed8', weight: 4, dashArray: '10, 10' }).addTo(map);
                    map.fitBounds(line.getBounds(), { padding: [40, 40] });
                }
            }

            trackingPoints.forEach(function(pt) {
                if (pt.lat !== null && pt.lng !== null) {
                    L.circleMarker([pt.lat, pt.lng], { radius: 7, color: '#f59e0b', fillColor: '#fbbf24', fillOpacity: 0.9 })
                        .addTo(map).bindPopup('<b>' + pt.status + '</b><br>' + (pt.location || ''));
                }
            });

            if (originCoords) {
                L.marker(originCoords).addTo(map).bindPopup('<b>Origin:</b> ' + originName);
                drawPublicRoute();
            } else if (originName) {
                $.getJSON('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(originName.split(' (')[0]), function(d) {
                    if (d && d.length > 0) {
                        originCoords = [parseFloat(d[0].lat), parseFloat(d[0].lon)];
                        L.marker(originCoords).addTo(map).bindPopup('<b>Origin:</b> ' + originName);
                        drawPublicRoute();
                    }
                });
            }

            if (destCoords) {
                L.marker(destCoords).addTo(map).bindPopup('<b>Destination:</b> ' + destName);
                drawPublicRoute();
            } else if (destName) {
                $.getJSON('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(destName.split(' (')[0]), function(d) {
                    if (d && d.length > 0) {
                        destCoords = [parseFloat(d[0].lat), parseFloat(d[0].lon)];
                        L.marker(destCoords).addTo(map).bindPopup('<b>Destination:</b> ' + destName);
                        drawPublicRoute();
                    }
                });
            }
        });
    </script>
    @endif
</body>
</html>
