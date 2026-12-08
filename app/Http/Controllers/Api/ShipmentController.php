<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Shipment::with(['origin', 'destination', 'carrier'])->latest('id');

        if ($request->user()->role === 'customer') {
            $query->where('customer_id', $request->user()->id);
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

        return response()->json([
            'status' => 'success',
            'data' => $query->paginate(10),
        ], 200);
    }

    public function store(Request $request, TrackingService $trackingService)
    {
        if ($request->user()->role === 'customer') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        try {
            $validated = $request->validate([
                'tracking_number' => 'required|string|unique:shipments',
                'customer_id' => 'required|exists:users,id',
                'carrier_id' => 'nullable|exists:carriers,id',
                'origin_id' => 'required|exists:locations,id',
                'destination_id' => 'required|exists:locations,id',
                'cargo_type' => 'required|string',
                'weight' => 'required|numeric',
                'expected_departure' => 'required|date',
                'expected_arrival' => 'required|date',
                'estimated_arrival' => 'nullable|date',
                'status' => 'sometimes|in:CREATED,BOOKED',
                'current_location' => 'nullable|string|max:255',
            ]);

            $validated['status'] = $validated['status'] ?? 'CREATED';
            $shipment = Shipment::create($validated);
            $trackingService->recordInitialEvent($shipment, $request->user()->id);

            return response()->json([
                'status' => 'success',
                'message' => 'Shipment created successfully',
                'data' => $shipment->fresh(['origin', 'destination', 'carrier', 'trackingEvents']),
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function show(Request $request, $id)
    {
        $shipment = Shipment::with(['origin', 'destination', 'carrier', 'trackingEvents', 'exceptions'])->find($id);

        if (! $shipment) {
            return response()->json(['status' => 'error', 'message' => 'Shipment not found'], 404);
        }

        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $shipment,
        ], 200);
    }

    public function update(Request $request, $id, TrackingService $trackingService)
    {
        if ($request->user()->role === 'customer') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        $shipment = Shipment::find($id);

        if (! $shipment) {
            return response()->json(['status' => 'error', 'message' => 'Shipment not found'], 404);
        }

        try {
            $validated = $request->validate([
                'status' => 'sometimes|required|string',
                'weight' => 'sometimes|required|numeric',
                'estimated_arrival' => 'sometimes|nullable|date',
                'current_location' => 'sometimes|nullable|string|max:255',
                'exception_note' => 'sometimes|nullable|string',
            ]);

            if (isset($validated['status']) && $validated['status'] !== $shipment->status) {
                $trackingService->updateTrackingStatus(
                    $shipment,
                    $validated['status'],
                    null,
                    $validated['current_location'] ?? null,
                    null,
                    null,
                    $request->user()->id
                );
                unset($validated['status']);
            }

            if (! empty($validated)) {
                $shipment->update($validated);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Shipment updated successfully',
                'data' => $shipment->fresh(['origin', 'destination', 'trackingEvents']),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function destroy(Request $request, $id)
    {
        if ($request->user()->role === 'customer') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        $shipment = Shipment::find($id);

        if (! $shipment) {
            return response()->json(['status' => 'error', 'message' => 'Shipment not found'], 404);
        }

        $shipment->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Shipment deleted successfully',
        ], 200);
    }

    public function getTracking(Request $request, $id)
    {
        $shipment = Shipment::with('trackingEvents')->find($id);

        if (! $shipment) {
            return response()->json(['status' => 'error', 'message' => 'Shipment not found'], 404);
        }

        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'tracking_number' => $shipment->tracking_number,
                'current_status' => $shipment->status,
                'current_location' => $shipment->current_location,
                'updated_at' => $shipment->updated_at,
                'events' => $shipment->trackingEvents,
            ],
        ], 200);
    }

    public function updateTracking(Request $request, $id, TrackingService $trackingService)
    {
        if ($request->user()->role === 'customer') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        $shipment = Shipment::find($id);

        if (! $shipment) {
            return response()->json(['status' => 'error', 'message' => 'Shipment not found'], 404);
        }

        try {
            $validated = $request->validate([
                'status' => 'required|string',
                'location_name' => 'nullable|string|max:255',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
                'description' => 'nullable|string',
            ]);

            $updatedShipment = $trackingService->updateTrackingStatus(
                $shipment,
                $validated['status'],
                $validated['description'] ?? null,
                $validated['location_name'] ?? null,
                isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                isset($validated['longitude']) ? (float) $validated['longitude'] : null,
                $request->user()->id
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Tracking status updated',
                'data' => $updatedShipment,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function checkEta(Request $request, $id, EtaService $etaService)
    {
        $shipment = Shipment::find($id);

        if (! $shipment) {
            return response()->json(['status' => 'error', 'message' => 'Shipment not found'], 404);
        }

        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'tracking_number' => $shipment->tracking_number,
                'expected_arrival' => $shipment->expected_arrival,
                'estimated_arrival' => $shipment->estimated_arrival,
                'delay_analysis' => $etaService->calculateDelay($shipment),
            ],
        ], 200);
    }
}
