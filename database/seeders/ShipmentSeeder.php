<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'dinda@customer.com')->first() ?? User::where('role', 'customer')->first();
        $admin = User::where('email', 'admin@cargotrace.com')->first() ?? User::first();
        $operator = User::where('email', 'operator@cargotrace.com')->first() ?? $admin;

        if (! $customer || ! $admin) {
            return;
        }

        $origin = Location::where('name', 'like', '%Incheon%')->first() ?? Location::first();
        $destination = Location::where('name', 'like', '%Soekarno-Hatta%')->first() ?? Location::skip(1)->first() ?? $origin;
        $carrier = Carrier::first();

        if (! $origin || ! $destination) {
            return;
        }

        // 1. Sample shipment IN_TRANSIT + DELAYED (MEDIUM 12h) + Tracking Events + Structured Exception
        $shipment1 = Shipment::firstOrCreate(
            ['tracking_number' => 'CARGO-KR-001'],
            [
                'customer_id' => $customer->id,
                'carrier_id' => $carrier?->id,
                'origin_id' => $origin->id,
                'destination_id' => $destination->id,
                'cargo_type' => 'K-Pop Album & Lightstick',
                'weight' => 12.50,
                'expected_departure' => now()->subDays(1),
                'expected_arrival' => now()->addDays(2),
                'estimated_arrival' => now()->addDays(2)->addHours(12),
                'status' => 'IN_TRANSIT',
                'current_location' => 'Changi Airport (SIN) - Singapore',
                'exception_note' => 'Transit customs hold (12h delay)',
            ]
        );

        if ($shipment1->trackingEvents()->count() === 0) {
            $events1 = [
                [
                    'status' => 'CREATED',
                    'location_name' => $origin->name,
                    'latitude' => $origin->latitude ?? 37.4602,
                    'longitude' => $origin->longitude ?? 126.4407,
                    'description' => 'Order pengiriman dibuat di sistem CargoTrace.',
                    'created_by' => $admin->id,
                    'created_at' => now()->subHours(30),
                ],
                [
                    'status' => 'BOOKED',
                    'location_name' => $origin->name,
                    'latitude' => $origin->latitude ?? 37.4602,
                    'longitude' => $origin->longitude ?? 126.4407,
                    'description' => 'Slot kargo udara dikonfirmasi oleh maskapai.',
                    'created_by' => $operator->id,
                    'created_at' => now()->subHours(24),
                ],
                [
                    'status' => 'PICKED_UP',
                    'location_name' => $origin->name,
                    'latitude' => $origin->latitude ?? 37.4602,
                    'longitude' => $origin->longitude ?? 126.4407,
                    'description' => 'Kargo diambil dan masuk pemeriksaan terminal kargo.',
                    'created_by' => $operator->id,
                    'created_at' => now()->subHours(18),
                ],
                [
                    'status' => 'IN_TRANSIT',
                    'location_name' => 'Changi Airport (SIN) - Singapore',
                    'latitude' => 1.3644,
                    'longitude' => 103.9915,
                    'description' => 'Pesawat kargo transit di Singapura sebelum menuju Jakarta.',
                    'created_by' => $operator->id,
                    'created_at' => now()->subHours(4),
                ],
            ];

            foreach ($events1 as $ev) {
                TrackingEvent::create([
                    'shipment_id' => $shipment1->id,
                    'status' => $ev['status'],
                    'location_name' => $ev['location_name'],
                    'latitude' => $ev['latitude'],
                    'longitude' => $ev['longitude'],
                    'description' => $ev['description'],
                    'created_by' => $ev['created_by'],
                    'created_at' => $ev['created_at'],
                    'updated_at' => $ev['created_at'],
                ]);
            }
        }

        if ($shipment1->exceptions()->count() === 0) {
            ShipmentException::create([
                'shipment_id' => $shipment1->id,
                'type' => 'CUSTOMS_HOLD',
                'severity' => 'MEDIUM',
                'status' => 'OPEN',
                'description' => 'Pemeriksaan dokumen manifes transit di hub Singapura.',
            ]);
        }

        // 2. Sample shipment BOOKED + ON_TIME for customer
        $shipment2 = Shipment::firstOrCreate(
            ['tracking_number' => 'CARGO-ID-002'],
            [
                'customer_id' => $customer->id,
                'carrier_id' => $carrier?->id,
                'origin_id' => $origin->id,
                'destination_id' => $destination->id,
                'cargo_type' => 'Official Concert Merchandise',
                'weight' => 5.00,
                'expected_departure' => now()->addHours(6),
                'expected_arrival' => now()->addDays(3),
                'estimated_arrival' => now()->addDays(3),
                'status' => 'BOOKED',
                'current_location' => $origin->name,
            ]
        );

        if ($shipment2->trackingEvents()->count() === 0) {
            TrackingEvent::create([
                'shipment_id' => $shipment2->id,
                'status' => 'CREATED',
                'location_name' => $origin->name,
                'latitude' => $origin->latitude ?? 37.4602,
                'longitude' => $origin->longitude ?? 126.4407,
                'description' => 'Shipment terdaftar di sistem.',
                'created_by' => $admin->id,
                'created_at' => now()->subHours(6),
                'updated_at' => now()->subHours(6),
            ]);
            TrackingEvent::create([
                'shipment_id' => $shipment2->id,
                'status' => 'BOOKED',
                'location_name' => $origin->name,
                'latitude' => $origin->latitude ?? 37.4602,
                'longitude' => $origin->longitude ?? 126.4407,
                'description' => 'Jadwal penerbangan kargo telah dipesan.',
                'created_by' => $operator->id,
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHours(2),
            ]);
        }

        // 3. Shipment belonging to admin (used to verify customer authorization isolation)
        $shipment3 = Shipment::firstOrCreate(
            ['tracking_number' => 'CARGO-ADM-003'],
            [
                'customer_id' => $admin->id,
                'carrier_id' => $carrier?->id,
                'origin_id' => $destination->id,
                'destination_id' => $origin->id,
                'cargo_type' => 'Internal Logistics Equipment',
                'weight' => 20.00,
                'expected_departure' => now()->addDays(1),
                'expected_arrival' => now()->addDays(4),
                'estimated_arrival' => now()->addDays(4),
                'status' => 'CREATED',
                'current_location' => $destination->name,
            ]
        );

        if ($shipment3->trackingEvents()->count() === 0) {
            TrackingEvent::create([
                'shipment_id' => $shipment3->id,
                'status' => 'CREATED',
                'location_name' => $destination->name,
                'latitude' => $destination->latitude ?? -6.1256,
                'longitude' => $destination->longitude ?? 106.6558,
                'description' => 'Shipment internal terdaftar.',
                'created_by' => $admin->id,
            ]);
        }
    }
}
