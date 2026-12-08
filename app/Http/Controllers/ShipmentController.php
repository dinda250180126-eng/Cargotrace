<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\EtaService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Shipment::with(['origin', 'destination', 'carrier'])->latest('id');

        if (Auth::user()->role === 'customer') {
            $query->where('customer_id', Auth::id());
        }

        if ($search = trim((string) $request->input('search'))) {
            $like = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($search, $like) {
                $q->where('tracking_number', $like, "%{$search}%")
                    ->orWhere('cargo_type', $like, "%{$search}%")
                    ->orWhere('current_location', $like, "%{$search}%");
            });
        }

        if ($status = trim((string) $request->input('status'))) {
            $query->where('status', $status);
        }

        $shipments = $query->paginate(10);

        return view('shipments.index', compact('shipments'));
    }

    public function publicTrack(Request $request, EtaService $etaService)
    {
        $trackingNumber = trim((string) $request->input('tracking_number'));
        $shipment = null;
        $etaAnalysis = null;
        $originCoordsPreset = null;
        $destCoordsPreset = null;
        $trackingPoints = [];
        $notFound = false;

        if ($trackingNumber !== '') {
            $shipment = Shipment::with(['origin', 'destination', 'trackingEvents', 'exceptions'])
                ->whereRaw('LOWER(tracking_number) = ?', [mb_strtolower($trackingNumber)])
                ->first();

            if ($shipment) {
                $etaAnalysis = $etaService->calculateDelay($shipment);
                [$originCoordsPreset, $destCoordsPreset, $trackingPoints] = $this->extractMapData($shipment);
            } else {
                $notFound = true;
            }
        }

        return view('track', compact(
            'trackingNumber',
            'shipment',
            'etaAnalysis',
            'originCoordsPreset',
            'destCoordsPreset',
            'trackingPoints',
            'notFound'
        ));
    }

    public function track(Request $request)
    {
        $trackingNumber = trim((string) $request->input('tracking_number'));

        if ($trackingNumber === '') {
            return redirect()->back()->with('error', 'Masukkan nomor resi terlebih dahulu.');
        }

        $shipment = Shipment::whereRaw('LOWER(tracking_number) = ?', [mb_strtolower($trackingNumber)])->first();

        if (! $shipment) {
            return redirect()->back()->with('error', "Nomor resi '{$trackingNumber}' tidak ditemukan.");
        }

        if (Auth::user()->role === 'customer' && $shipment->customer_id !== Auth::id()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk melacak resi tersebut.');
        }

        return redirect()->route('shipments.show', $shipment);
    }

    public function create()
    {
        if (Auth::user()->role === 'customer') {
            abort(403, 'Unauthorized action.');
        }

        $carriers = Carrier::all();
        $locations = Location::select('id', 'name')->get();
        $customers = User::where('role', 'customer')->get();

        return view('shipments.create', compact('carriers', 'locations', 'customers'));
    }

    public function store(Request $request, TrackingService $trackingService)
    {
        if (Auth::user()->role === 'customer') {
            abort(403, 'Unauthorized action.');
        }

        $validated = $this->validateShipment($request);
        $shipment = Shipment::create($validated);
        $trackingService->recordInitialEvent($shipment, Auth::id());

        AuditLog::create([
            'user_name' => Auth::user()->name,
            'action' => 'CREATE',
            'description' => 'Membuat resi pengiriman global baru: ' . $shipment->tracking_number,
        ]);

        return redirect('/shipments')->with('success', 'Resi baru berhasil dibuat!');
    }

    public function show(Shipment $shipment, EtaService $etaService)
    {
        if (Auth::user()->role === 'customer' && $shipment->customer_id !== Auth::id()) {
            abort(403, 'Unauthorized action. You can only view your own shipments.');
        }

        $shipment->load(['origin', 'destination', 'carrier', 'trackingEvents.creator', 'exceptions']);
        $etaAnalysis = $etaService->calculateDelay($shipment);
        $allowedNextStatuses = TrackingService::VALID_TRANSITIONS[$shipment->status] ?? [];
        [$originCoordsPreset, $destCoordsPreset, $trackingPoints] = $this->extractMapData($shipment);

        return view('shipments.show', compact(
            'shipment',
            'etaAnalysis',
            'allowedNextStatuses',
            'originCoordsPreset',
            'destCoordsPreset',
            'trackingPoints'
        ));
    }

    private function extractMapData(Shipment $shipment): array
    {
        $originCoords = ($shipment->origin && $shipment->origin->latitude && $shipment->origin->longitude)
            ? [(float) $shipment->origin->latitude, (float) $shipment->origin->longitude]
            : null;
        $destCoords = ($shipment->destination && $shipment->destination->latitude && $shipment->destination->longitude)
            ? [(float) $shipment->destination->latitude, (float) $shipment->destination->longitude]
            : null;
        $points = $shipment->trackingEvents->map(function ($ev) {
            return [
                'status' => $ev->status,
                'location' => $ev->location_name,
                'lat' => $ev->latitude !== null ? (float) $ev->latitude : null,
                'lng' => $ev->longitude !== null ? (float) $ev->longitude : null,
            ];
        })->values()->all();

        return [$originCoords, $destCoords, $points];
    }

    public function destroy(Shipment $shipment)
    {
        if (Auth::user()->role === 'customer') {
            abort(403, 'Unauthorized action.');
        }

        $trackingNumber = $shipment->tracking_number;
        $shipment->delete();

        AuditLog::create([
            'user_name' => Auth::user()->name,
            'action' => 'DELETE',
            'description' => 'Menghapus data resi pengiriman: ' . $trackingNumber,
        ]);

        return redirect('/shipments')->with('success', 'Data resi berhasil dihapus.');
    }

    public function edit(Shipment $shipment)
    {
        if (Auth::user()->role === 'customer') {
            abort(403, 'Unauthorized action.');
        }

        $carriers = Carrier::all();
        $locations = Location::select('id', 'name')->get();
        $customers = User::where('role', 'customer')->get();
        $allowedNextStatuses = TrackingService::VALID_TRANSITIONS[$shipment->status] ?? [];

        return view('shipments.edit', compact('shipment', 'carriers', 'locations', 'customers', 'allowedNextStatuses'));
    }

    public function update(Request $request, Shipment $shipment, TrackingService $trackingService)
    {
        if (Auth::user()->role === 'customer') {
            abort(403, 'Unauthorized action.');
        }

        $validated = $this->validateShipment($request, $shipment->id);
        $newStatus = $validated['status'];
        unset($validated['status']);

        if ($newStatus !== $shipment->status) {
            $trackingService->updateTrackingStatus(
                $shipment,
                $newStatus,
                'Status diperbarui melalui halaman Edit Shipment.',
                $validated['current_location'] ?? null,
                null,
                null,
                Auth::id()
            );
        }

        $shipment->update($validated);

        AuditLog::create([
            'user_name' => Auth::user()->name,
            'action' => 'UPDATE',
            'description' => 'Memperbarui status atau data resi pengiriman: ' . $shipment->tracking_number,
        ]);

        return redirect('/shipments')->with('success', 'Data resi berhasil diperbarui!');
    }

    public function addTrackingEvent(Request $request, Shipment $shipment, TrackingService $trackingService)
    {
        if (Auth::user()->role === 'customer') {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'status' => 'required|string',
            'location_name' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => 'nullable|string|max:1000',
        ]);

        $trackingService->updateTrackingStatus(
            $shipment,
            $validated['status'],
            $validated['description'] ?? null,
            $validated['location_name'],
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            Auth::id()
        );

        AuditLog::create([
            'user_name' => Auth::user()->name,
            'action' => 'UPDATE',
            'description' => "Update tracking {$shipment->tracking_number} -> {$validated['status']} ({$validated['location_name']})",
        ]);

        return redirect()->route('shipments.show', $shipment)->with('success', 'Riwayat tracking berhasil ditambahkan!');
    }

    public function storeException(Request $request, Shipment $shipment)
    {
        if (Auth::user()->role === 'customer') {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
            'severity' => 'required|in:LOW,MEDIUM,HIGH',
            'status' => 'nullable|in:OPEN,INVESTIGATING,RESOLVED',
            'description' => 'required|string|max:1000',
        ]);

        $status = $validated['status'] ?? 'OPEN';
        ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => $validated['type'],
            'severity' => $validated['severity'],
            'status' => $status,
            'description' => $validated['description'],
            'resolved_at' => $status === 'RESOLVED' ? now() : null,
        ]);

        AuditLog::create([
            'user_name' => Auth::user()->name,
            'action' => 'CREATE',
            'description' => "Mencatat exception {$validated['type']} ({$validated['severity']}) pada resi {$shipment->tracking_number}",
        ]);

        return redirect()->route('shipments.show', $shipment)->with('success', 'Exception pengiriman berhasil dicatat!');
    }

    public function updateException(Request $request, ShipmentException $exception)
    {
        if (Auth::user()->role === 'customer') {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'status' => 'required|in:OPEN,INVESTIGATING,RESOLVED',
        ]);

        $exception->update([
            'status' => $validated['status'],
            'resolved_at' => $validated['status'] === 'RESOLVED' ? now() : null,
        ]);

        return redirect()->route('shipments.show', $exception->shipment_id)->with('success', 'Status exception berhasil diperbarui!');
    }

    /**
     * Validate shipment payload for store and update.
     */
    private function validateShipment(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = $ignoreId
            ? 'required|unique:shipments,tracking_number,' . $ignoreId
            : 'required|unique:shipments';

        return $request->validate([
            'tracking_number' => $uniqueRule,
            'customer_id' => 'required|exists:users,id',
            'carrier_id' => 'nullable|exists:carriers,id',
            'status' => 'required|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELAYED,EXCEPTION,DELIVERED,CANCELLED,RETURNED',
            'weight' => 'required|numeric',
            'origin_id' => 'required|exists:locations,id',
            'destination_id' => 'required|exists:locations,id',
            'cargo_type' => 'required|string',
            'expected_departure' => 'required|date',
            'expected_arrival' => 'required|date',
            'estimated_arrival' => 'nullable|date',
            'current_location' => 'nullable|string|max:255',
            'exception_note' => 'nullable|string',
        ]);
    }
}
