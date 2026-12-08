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
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { font-family: 'Nunito', ui-sans-serif, system-ui, sans-serif; }
        #public-route-map { height: 360px; width: 100%; border-radius: 1rem; z-index: 1; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 flex flex-col">

    <!-- Navbar Navy -->
    <header class="bg-[#0b1f44] text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('track.public') }}" class="flex items-center gap-3 font-black text-lg tracking-tight">
                <span class="w-9 h-9 rounded-xl bg-white text-[#0b1f44] flex items-center justify-center text-lg shadow">✈️</span>
                <span>CargoTrace</span>
            </a>

            <div class="flex items-center gap-3">
                <!-- Toggle Bahasa ID / EN -->
                <div class="inline-flex rounded-xl bg-white/10 p-1 text-xs font-black">
                    <a href="{{ route('lang.switch', 'id') }}"
                       class="px-3 py-1.5 rounded-lg transition {{ !$isEn ? 'bg-white text-[#0b1f44] shadow-sm' : 'text-white/80 hover:text-white' }}">
                        ID
                    </a>
                    <a href="{{ route('lang.switch', 'en') }}"
                       class="px-3 py-1.5 rounded-lg transition {{ $isEn ? 'bg-white text-[#0b1f44] shadow-sm' : 'text-white/80 hover:text-white' }}">
                        EN
                    </a>
                </div>

                @auth
                    <a href="{{ route('dashboard') }}" class="bg-white text-[#0b1f44] hover:bg-blue-50 font-black text-xs px-4 py-2 rounded-xl shadow transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="bg-white text-[#0b1f44] hover:bg-blue-50 font-black text-xs px-4 py-2 rounded-xl shadow transition">
                        {{ $isEn ? 'Sign In' : 'Masuk Sistem' }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Konten Utama -->
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-10 space-y-8">
        <!-- Kartu Pencarian Resi -->
        <div class="w-full max-w-lg bg-white rounded-3xl shadow-xl shadow-slate-200/70 border border-slate-100 p-8 sm:p-10 text-center">
            <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-[#0b1f44] text-white flex items-center justify-center text-2xl shadow-lg">
                ✈️
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-[#0b1f44] tracking-tight">CargoTrace</h1>
            <p class="text-xs sm:text-sm text-slate-500 font-semibold mt-1 mb-7">
                {{ $isEn ? 'Global Logistics Visibility & Shipment Tracking Platform' : 'Platform Pelacakan & Transparansi Logistik Global' }}
            </p>

            @if($notFound)
                <div class="mb-5 bg-red-50 border border-red-200 text-red-700 text-xs font-bold px-4 py-3 rounded-xl">
                    {{ $isEn ? "Tracking number '{$trackingNumber}' was not found." : "Nomor resi '{$trackingNumber}' tidak ditemukan." }}
                </div>
            @endif

            <form action="{{ route('track.public') }}" method="GET" class="space-y-4">
                <input type="text" name="tracking_number" value="{{ $trackingNumber }}" required
                       placeholder="{{ $isEn ? 'ENTER TRACKING NUMBER (E.G.: CARGO-KR-001)' : 'MASUKKAN NOMOR RESI (CONTOH: CARGO-KR-001)' }}"
                       class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3.5 text-center text-xs sm:text-sm font-black tracking-wider text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0b1f44]">
                <button type="submit"
                        class="w-full bg-[#0b1f44] hover:bg-[#132f63] text-white font-black text-xs sm:text-sm tracking-widest uppercase py-3.5 rounded-xl shadow-lg transition">
                    {{ $isEn ? 'TRACK SHIPMENT' : 'LACAK PENGIRIMAN' }}
                </button>
            </form>

            <div class="mt-6">
                <a href="{{ Auth::check() ? route('dashboard') : route('login') }}" class="text-xs font-bold text-slate-500 hover:text-[#0b1f44] transition">
                    {{ $isEn ? 'Go to System Dashboard' : 'Masuk ke Dashboard Sistem' }}
                </a>
            </div>
        </div>

        <!-- Hasil Pelacakan Publik -->
        @if($shipment)
        <div class="w-full max-w-4xl space-y-6">
            <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-4 mb-6">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest text-slate-400">{{ $isEn ? 'Tracking Number' : 'Nomor Resi' }}</p>
                        <h2 class="text-2xl font-black text-[#0b1f44]">{{ $shipment->tracking_number }}</h2>
                    </div>
                    <span class="inline-flex items-center px-5 py-2 rounded-full text-xs font-black bg-blue-100 text-blue-900">
                        {{ $shipment->status }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <p class="text-[11px] font-black uppercase text-slate-400">{{ $isEn ? 'Origin' : 'Bandara Asal' }}</p>
                        <p class="font-bold text-slate-800 text-sm mt-1">{{ $shipment->origin->name ?? '-' }}</p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <p class="text-[11px] font-black uppercase text-slate-400">{{ $isEn ? 'Current Location' : 'Lokasi Saat Ini' }}</p>
                        <p class="font-bold text-blue-800 text-sm mt-1">{{ $shipment->current_location ?? ($shipment->origin->name ?? '-') }}</p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <p class="text-[11px] font-black uppercase text-slate-400">{{ $isEn ? 'Destination' : 'Bandara Tujuan' }}</p>
                        <p class="font-bold text-slate-800 text-sm mt-1">{{ $shipment->destination->name ?? '-' }}</p>
                    </div>
                </div>

                @if($etaAnalysis)
                <div class="p-4 rounded-2xl border mb-6 {{ ($etaAnalysis['status'] ?? '') === 'DELAYED' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' }}">
                    <p class="text-xs font-black uppercase tracking-wider">
                        ETA Status: {{ $etaAnalysis['status'] }}
                        @if(($etaAnalysis['severity'] ?? 'NONE') !== 'NONE')
                            • Severity: {{ $etaAnalysis['severity'] }} ({{ $etaAnalysis['delay_hours'] }}h)
                        @endif
                    </p>
                    <p class="text-xs font-semibold mt-1">{{ $etaAnalysis['message'] }}</p>
                </div>
                @endif

                <!-- Peta Rute Publik -->
                <div id="public-route-map" class="mb-6 border border-slate-200"></div>

                <!-- Riwayat Kronologis -->
                <h3 class="text-base font-black text-[#0b1f44] mb-4">{{ $isEn ? 'Tracking History' : 'Riwayat Pelacakan' }}</h3>
                <div class="space-y-3 border-l-4 border-blue-600 pl-5 ml-2">
                    @forelse($shipment->trackingEvents->reverse() as $event)
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 flex flex-col sm:flex-row sm:justify-between gap-2">
                            <div>
                                <p class="font-black text-slate-900 text-sm">{{ $event->status }}</p>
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
        @endif
    </main>

    <footer class="text-center py-5 text-xs text-slate-400 font-semibold">
        CargoTrace — Global Shipment Visibility &amp; Tracking Platform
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
