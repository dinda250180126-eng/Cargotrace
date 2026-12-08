<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CargoTraceUasTest extends TestCase
{
    use RefreshDatabase;

    private function createBaseEntities(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $carrier = Carrier::create(['name' => 'Korean Air Cargo', 'code' => 'KAC']);
        $origin = Location::create([
            'name' => 'Incheon International Airport',
            'country_code' => 'KR',
            'latitude' => 37.4602,
            'longitude' => 126.4407,
        ]);
        $destination = Location::create([
            'name' => 'Soekarno-Hatta International Airport',
            'country_code' => 'ID',
            'latitude' => -6.1256,
            'longitude' => 106.6558,
        ]);

        return compact('admin', 'operator', 'customerA', 'customerB', 'carrier', 'origin', 'destination');
    }

    public function test_customer_can_only_view_own_shipments_on_web_and_api(): void
    {
        $env = $this->createBaseEntities();

        $ownShipment = Shipment::create([
            'tracking_number' => 'OWN-001',
            'customer_id' => $env['customerA']->id,
            'carrier_id' => $env['carrier']->id,
            'origin_id' => $env['origin']->id,
            'destination_id' => $env['destination']->id,
            'cargo_type' => 'Album',
            'weight' => 2.5,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'status' => 'CREATED',
        ]);

        $otherShipment = Shipment::create([
            'tracking_number' => 'OTHER-002',
            'customer_id' => $env['customerB']->id,
            'carrier_id' => $env['carrier']->id,
            'origin_id' => $env['origin']->id,
            'destination_id' => $env['destination']->id,
            'cargo_type' => 'Laptop',
            'weight' => 3.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'status' => 'CREATED',
        ]);

        // Web index & show authorization
        $this->actingAs($env['customerA'])
            ->get('/shipments')
            ->assertOk()
            ->assertSee('OWN-001')
            ->assertDontSee('OTHER-002');

        $this->actingAs($env['customerA'])
            ->get("/shipments/{$otherShipment->id}")
            ->assertStatus(403);

        // API authorization
        Sanctum::actingAs($env['customerA']);
        $this->getJson('/api/shipments')
            ->assertOk()
            ->assertJsonFragment(['tracking_number' => 'OWN-001'])
            ->assertJsonMissing(['tracking_number' => 'OTHER-002']);

        $this->getJson("/api/shipments/{$otherShipment->id}")
            ->assertStatus(403);
    }

    public function test_shipment_lifecycle_allows_valid_transitions_and_rejects_invalid_jumps(): void
    {
        $env = $this->createBaseEntities();

        $shipment = Shipment::create([
            'tracking_number' => 'LIFE-001',
            'customer_id' => $env['customerA']->id,
            'carrier_id' => $env['carrier']->id,
            'origin_id' => $env['origin']->id,
            'destination_id' => $env['destination']->id,
            'cargo_type' => 'Electronics',
            'weight' => 5.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'status' => 'CREATED',
        ]);

        Sanctum::actingAs($env['operator']);

        // Reject invalid jump CREATED -> DELIVERED
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'DELIVERED',
        ])->assertStatus(422);

        // Valid sequential lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'BOOKED',
            'location_name' => 'Incheon Cargo Terminal',
            'description' => 'Slot booked',
        ])->assertOk();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'PICKED_UP',
            'location_name' => 'Incheon Gate 4',
            'description' => 'Picked up',
        ])->assertOk();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'IN_TRANSIT',
            'location_name' => 'Changi Airport (SIN)',
            'latitude' => 1.3644,
            'longitude' => 103.9915,
            'description' => 'In transit via Singapore',
        ])->assertOk();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'DELIVERED',
            'location_name' => 'Soekarno-Hatta Cargo Hub',
            'description' => 'Delivered to recipient',
        ])->assertOk();

        // Terminal status DELIVERED cannot be changed
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'IN_TRANSIT',
        ])->assertStatus(422);

        // Verify chronological tracking events and current location
        $trackingResponse = $this->getJson("/api/shipments/{$shipment->id}/tracking")->assertOk();
        $trackingResponse->assertJsonPath('data.current_status', 'DELIVERED');
        $trackingResponse->assertJsonPath('data.current_location', 'Soekarno-Hatta Cargo Hub');
        $this->assertCount(4, $trackingResponse->json('data.events'));
    }

    public function test_eta_delay_calculation_and_structured_exceptions(): void
    {
        $env = $this->createBaseEntities();
        $expected = now()->addDays(2);

        $shipment = Shipment::create([
            'tracking_number' => 'ETA-001',
            'customer_id' => $env['customerA']->id,
            'carrier_id' => $env['carrier']->id,
            'origin_id' => $env['origin']->id,
            'destination_id' => $env['destination']->id,
            'cargo_type' => 'Medical Supplies',
            'weight' => 8.0,
            'expected_departure' => now(),
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(10),
            'status' => 'IN_TRANSIT',
        ]);

        Sanctum::actingAs($env['operator']);

        $this->getJson("/api/shipments/{$shipment->id}/eta")
            ->assertOk()
            ->assertJsonPath('data.delay_analysis.status', 'DELAYED')
            ->assertJsonPath('data.delay_analysis.severity', 'MEDIUM')
            ->assertJsonPath('data.delay_analysis.delay_hours', 10);

        $exceptionRes = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Customs clearance inspection',
        ])->assertStatus(201);

        $exceptionId = $exceptionRes->json('data.id');

        $this->patchJson("/api/exceptions/{$exceptionId}", [
            'status' => 'RESOLVED',
        ])->assertOk()->assertJsonPath('data.status', 'RESOLVED');
    }

    public function test_web_lifecycle_rejects_invalid_transition_and_supports_search_and_pagination(): void
    {
        $env = $this->createBaseEntities();

        $shipment = Shipment::create([
            'tracking_number' => 'WEB-SEARCH-001',
            'customer_id' => $env['customerA']->id,
            'carrier_id' => $env['carrier']->id,
            'origin_id' => $env['origin']->id,
            'destination_id' => $env['destination']->id,
            'cargo_type' => 'K-Pop Merch',
            'weight' => 4.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'status' => 'CREATED',
        ]);

        // Reject invalid transition CREATED -> DELIVERED on Web
        $this->actingAs($env['operator'])
            ->from("/shipments/{$shipment->id}/edit")
            ->put("/shipments/{$shipment->id}", [
                'tracking_number' => 'WEB-SEARCH-001',
                'customer_id' => $env['customerA']->id,
                'carrier_id' => $env['carrier']->id,
                'origin_id' => $env['origin']->id,
                'destination_id' => $env['destination']->id,
                'cargo_type' => 'K-Pop Merch',
                'weight' => 4.0,
                'expected_departure' => now()->toDateTimeString(),
                'expected_arrival' => now()->addDays(2)->toDateTimeString(),
                'status' => 'DELIVERED',
            ])
            ->assertSessionHasErrors('status');

        // Search and status filter on Web /shipments
        $this->actingAs($env['admin'])
            ->get('/shipments?search=WEB-SEARCH-001&status=CREATED')
            ->assertOk()
            ->assertSee('WEB-SEARCH-001');

        // Navbar track-shipment redirects to shipment detail
        $this->actingAs($env['customerA'])
            ->get('/track-shipment?tracking_number=WEB-SEARCH-001')
            ->assertRedirect("/shipments/{$shipment->id}");
    }

    public function test_api_auth_carriers_locations_and_dashboard_rbac(): void
    {
        $env = $this->createBaseEntities();

        // API login issues Sanctum bearer token
        $loginRes = $this->postJson('/api/login', [
            'email' => $env['admin']->email,
            'password' => 'password',
        ])->assertOk();

        $token = $loginRes->json('data.token');
        $this->assertNotEmpty($token);

        // API carrier & location persistence
        $this->withToken($token)
            ->postJson('/api/carriers', ['name' => 'Singapore Airlines Cargo', 'code' => 'SQC'])
            ->assertStatus(201)
            ->assertJsonPath('data.code', 'SQC');

        $this->withToken($token)
            ->postJson('/api/locations', ['name' => 'Changi Airport', 'country_code' => 'SG'])
            ->assertStatus(201)
            ->assertJsonPath('data.country_code', 'SG');

        // Customer cannot access admin-only audit logs
        $this->actingAs($env['customerA'])
            ->get('/audit-logs')
            ->assertStatus(403);

        // Admin can access audit logs
        $this->actingAs($env['admin'])
            ->get('/audit-logs')
            ->assertOk();
    }

    public function test_all_web_pages_render_for_roles_and_customer_has_no_dashboard_chart(): void
    {
        $env = $this->createBaseEntities();

        $shipment = Shipment::create([
            'tracking_number' => 'RENDER-001',
            'customer_id' => $env['customerA']->id,
            'carrier_id' => null,
            'origin_id' => $env['origin']->id,
            'destination_id' => $env['destination']->id,
            'cargo_type' => 'Test Cargo',
            'weight' => 3.5,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'estimated_arrival' => now()->addDays(2)->addHours(4),
            'status' => 'IN_TRANSIT',
            'current_location' => 'Changi Airport',
        ]);

        // Dashboard: Admin & Operator see chart; Customer does NOT see chart
        $this->actingAs($env['admin'])->get('/dashboard')->assertOk()->assertSee('Distribusi Status Pengiriman');
        $this->actingAs($env['operator'])->get('/dashboard')->assertOk()->assertSee('Distribusi Status Pengiriman');
        $this->actingAs($env['customerA'])->get('/dashboard')->assertOk()->assertDontSee('Distribusi Status Pengiriman');

        // Shipment detail, create, edit (no Carrier dropdown on create/edit, no ParseError on show)
        $this->actingAs($env['customerA'])->get("/shipments/{$shipment->id}")->assertOk()->assertSee('RENDER-001');
        $this->actingAs($env['operator'])->get("/shipments/{$shipment->id}")->assertOk()->assertSee('RENDER-001');
        $this->actingAs($env['admin'])->get("/shipments/{$shipment->id}")->assertOk()->assertSee('RENDER-001');

        $this->actingAs($env['admin'])->get('/shipments/create')->assertOk()->assertDontSee('Carrier / Ekspedisi');
        $this->actingAs($env['operator'])->get("/shipments/{$shipment->id}/edit")->assertOk()->assertDontSee('Carrier / Ekspedisi');

        // Locations, carriers, users, audit-logs, profile
        $this->actingAs($env['admin'])->get('/locations')->assertOk();
        $this->actingAs($env['operator'])->get('/locations/create')->assertOk();
        $this->actingAs($env['admin'])->get('/carriers')->assertOk();
        $this->actingAs($env['admin'])->get('/users')->assertOk();
        $this->actingAs($env['admin'])->get('/audit-logs')->assertOk();
        $this->actingAs($env['customerA'])->get('/profile')->assertOk();
    }

    public function test_public_track_page_and_language_switcher_work_without_login(): void
    {
        $env = $this->createBaseEntities();

        Shipment::create([
            'tracking_number' => 'PUB-001',
            'customer_id' => $env['customerA']->id,
            'carrier_id' => null,
            'origin_id' => $env['origin']->id,
            'destination_id' => $env['destination']->id,
            'cargo_type' => 'Public Track Merch',
            'weight' => 1.5,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'estimated_arrival' => now()->addDays(2),
            'status' => 'IN_TRANSIT',
            'current_location' => 'Changi Airport (SIN)',
        ]);

        // Public track page renders for guests
        $this->get('/track')->assertOk()->assertSee('Lacak Pengiriman');

        // Public search finds shipment (case-insensitive) and displays tracking status
        $this->get('/track?tracking_number=pub-001')
            ->assertOk()
            ->assertSee('PUB-001')
            ->assertSee('Changi Airport (SIN)');

        // Unknown tracking number displays friendly notice
        $this->get('/track?tracking_number=NOT-EXIST-999')
            ->assertOk()
            ->assertSee('NOT-EXIST-999');

        // Language switch EN / ID persists in session
        $this->from('/track')->get('/lang/en')->assertRedirect('/track');
        $this->get('/track')->assertOk()->assertSee('Track Shipment');
        $this->get('/login')->assertOk()->assertSee('Sign In');

        $this->from('/track')->get('/lang/id')->assertRedirect('/track');
        $this->get('/track')->assertOk()->assertSee('Lacak Pengiriman');
    }
}
