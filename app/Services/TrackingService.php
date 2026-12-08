<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    /**
     * Allowed sequential status transitions for shipment lifecycle.
     */
    public const VALID_TRANSITIONS = [
        'CREATED'    => ['BOOKED', 'CANCELLED'],
        'BOOKED'     => ['PICKED_UP', 'CANCELLED'],
        'PICKED_UP'  => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED', 'DELAYED', 'EXCEPTION'],
        'DELAYED'    => ['IN_TRANSIT', 'DELIVERED', 'EXCEPTION'],
        'EXCEPTION'  => ['IN_TRANSIT', 'RETURNED'],
        'DELIVERED'  => [],
        'CANCELLED'  => [],
        'RETURNED'   => [],
    ];

    /**
     * Validate and apply a status transition, recording a tracking event.
     */
    public function updateTrackingStatus(
        Shipment $shipment,
        string $newStatus,
        ?string $description = null,
        ?string $locationName = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?int $userId = null
    ): Shipment {
        $currentStatus = $shipment->status ?? 'CREATED';

        if (in_array($currentStatus, ['DELIVERED', 'CANCELLED', 'RETURNED'], true)) {
            throw ValidationException::withMessages([
                'status' => "Pengiriman sudah berstatus {$currentStatus} dan tidak dapat diubah lagi.",
            ]);
        }

        $allowed = self::VALID_TRANSITIONS[$currentStatus] ?? [];
        if (! in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "Transisi tidak valid: Tidak bisa berpindah dari {$currentStatus} ke {$newStatus}.",
            ]);
        }

        $resolvedLocation = $locationName ?: ($shipment->current_location ?: $shipment->origin?->name);
        $resolvedUserId = $userId ?? auth()->id() ?? $shipment->customer_id ?? User::value('id');

        $shipment->update([
            'status' => $newStatus,
            'current_location' => $resolvedLocation,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => $newStatus,
            'location_name' => $resolvedLocation,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'description' => $description ?: "Status diperbarui menjadi {$newStatus}",
            'created_by' => $resolvedUserId,
        ]);

        return $shipment->fresh(['origin', 'destination', 'trackingEvents']);
    }

    /**
     * Record the initial tracking event when a shipment is first created.
     */
    public function recordInitialEvent(Shipment $shipment, ?int $userId = null): void
    {
        $origin = $shipment->origin;
        $locationName = $shipment->current_location ?: ($origin?->name ?? 'Origin Facility');
        $resolvedUserId = $userId ?? auth()->id() ?? $shipment->customer_id ?? User::value('id');

        if (! $shipment->current_location) {
            $shipment->update(['current_location' => $locationName]);
        }

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => $shipment->status ?? 'CREATED',
            'location_name' => $locationName,
            'latitude' => $origin?->latitude,
            'longitude' => $origin?->longitude,
            'description' => 'Shipment dibuat dan terdaftar di sistem.',
            'created_by' => $resolvedUserId,
        ]);
    }
}
