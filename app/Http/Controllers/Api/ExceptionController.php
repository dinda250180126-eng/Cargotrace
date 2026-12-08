<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExceptionController extends Controller
{
    public function index(Request $request, $id)
    {
        $shipment = Shipment::with('exceptions')->find($id);

        if (! $shipment) {
            return response()->json(['status' => 'error', 'message' => 'Shipment not found'], 404);
        }

        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        return response()->json([
            'status' => 'success',
            'shipment_id' => $shipment->id,
            'data' => $shipment->exceptions,
        ], 200);
    }

    public function store(Request $request, $id)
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
                'type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
                'severity' => 'required|in:LOW,MEDIUM,HIGH',
                'status' => 'sometimes|in:OPEN,INVESTIGATING,RESOLVED',
                'description' => 'nullable|string',
            ]);

            $status = $validated['status'] ?? 'OPEN';
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $validated['type'],
                'severity' => $validated['severity'],
                'status' => $status,
                'description' => $validated['description'] ?? null,
                'resolved_at' => $status === 'RESOLVED' ? now() : null,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Exception logged successfully',
                'data' => $exception,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function update(Request $request, $id)
    {
        if ($request->user()->role === 'customer') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        $exception = ShipmentException::find($id);
        if (! $exception) {
            return response()->json(['status' => 'error', 'message' => 'Exception not found'], 404);
        }

        try {
            $validated = $request->validate([
                'status' => 'sometimes|in:OPEN,INVESTIGATING,RESOLVED',
                'severity' => 'sometimes|in:LOW,MEDIUM,HIGH',
                'description' => 'sometimes|nullable|string',
            ]);

            if (($validated['status'] ?? null) === 'RESOLVED' && ! $exception->resolved_at) {
                $validated['resolved_at'] = now();
            }

            $exception->update($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Exception updated successfully',
                'data' => $exception->fresh(),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }
}
