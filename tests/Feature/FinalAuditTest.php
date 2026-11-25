<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\ScenarioConfig;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ScenarioConfigSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            ScenarioConfigSeeder::class,
            CarrierSeeder::class,
            LocationSeeder::class,
            UserSeeder::class,
            ShipmentSeeder::class,
        ]);
    }

    /**
     * Audit 1: Verify all public and admin web pages render without error (HTTP 200).
     */
    public function test_all_admin_web_pages_render_successfully(): void
    {
        $admin = User::where('role', 'admin')->first();
        $shipment = Shipment::first();

        // Public
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);

        // Authenticated Admin Pages
        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/shipments')->assertStatus(200);
        $this->actingAs($admin)->get("/shipments/{$shipment->id}")->assertStatus(200);
        $this->actingAs($admin)->get('/shipments/create')->assertStatus(200);
        $this->actingAs($admin)->get("/shipments/{$shipment->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->get('/exceptions')->assertStatus(200);
        $this->actingAs($admin)->get('/carriers')->assertStatus(200);
        $this->actingAs($admin)->get('/locations')->assertStatus(200);
        $this->actingAs($admin)->get('/audit-logs')->assertStatus(200);
        $this->actingAs($admin)->get('/notifications')->assertStatus(200);
        $this->actingAs($admin)->get('/profile')->assertStatus(200);
    }

    /**
     * Audit 2: Verify Logistics Operator permissions and security boundaries.
     */
    public function test_operator_permissions_and_restrictions(): void
    {
        $operator = User::where('role', 'operator')->first();
        $shipment = Shipment::first();

        // Permitted
        $this->actingAs($operator)->get('/dashboard')->assertStatus(200);
        $this->actingAs($operator)->get('/shipments')->assertStatus(200);
        $this->actingAs($operator)->get("/shipments/{$shipment->id}")->assertStatus(200);
        $this->actingAs($operator)->get('/shipments/create')->assertStatus(200);
        $this->actingAs($operator)->get('/exceptions')->assertStatus(200);
        $this->actingAs($operator)->get('/carriers')->assertStatus(200);
        $this->actingAs($operator)->get('/locations')->assertStatus(200);

        // Forbidden: Operators CANNOT access Admin Audit Logs
        $this->actingAs($operator)->get('/audit-logs')->assertStatus(403);
    }

    /**
     * Audit 3: Strict Customer Multi-Tenant Isolation (Anti-leakage).
     */
    public function test_customer_isolation_and_tamper_protection(): void
    {
        $cust1 = User::where('email', 'customer1@cargotrace.com')->first();
        $cust2 = User::where('email', 'customer2@cargotrace.com')->first();

        $cust1Shipment = Shipment::where('customer_id', $cust1->id)->first();
        $cust2Shipment = Shipment::where('customer_id', $cust2->id)->first();

        // Customer 1 can view own shipment
        $this->actingAs($cust1)->get("/shipments/{$cust1Shipment->id}")->assertStatus(200);

        // Customer 1 CANNOT view Customer 2's shipment (403 Forbidden)
        $this->actingAs($cust1)->get("/shipments/{$cust2Shipment->id}")->assertStatus(403);

        // Customer 1 CANNOT create, edit, or delete shipments
        $this->actingAs($cust1)->get('/shipments/create')->assertStatus(403);
        $this->actingAs($cust1)->get("/shipments/{$cust1Shipment->id}/edit")->assertStatus(403);
        $this->actingAs($cust1)->delete("/shipments/{$cust1Shipment->id}")->assertStatus(403);

        // Customer 1 CANNOT access audit logs or master data management
        $this->actingAs($cust1)->get('/audit-logs')->assertStatus(403);
        $this->actingAs($cust1)->get('/carriers')->assertStatus(403);
        $this->actingAs($cust1)->get('/locations')->assertStatus(403);
    }

    /**
     * Audit 4: Shipment Lifecycle State Machine (Step-by-step validity).
     */
    public function test_lifecycle_state_machine_valid_and_invalid_transitions(): void
    {
        $operator = User::where('role', 'operator')->first();
        $service = app(ShipmentService::class);

        $shipment = Shipment::create([
            'shipment_number'         => 'CT-AUDIT-0001',
            'scenario_config_id'      => ScenarioConfig::first()->id,
            'customer_id'             => User::where('role', 'customer')->first()->id,
            'carrier_id'              => Carrier::first()->id,
            'origin_location_id'      => Location::first()->id,
            'destination_location_id' => Location::skip(1)->first()->id,
            'cargo_type'              => 'Audit Goods',
            'weight_kg'               => 1500,
            'status'                  => 'CREATED',
            'expected_departure'      => now(),
            'expected_arrival'        => now()->addDays(7),
        ]);

        // Sequential valid progression
        $service->updateStatus($shipment, 'BOOKED', $operator);
        $this->assertEquals('BOOKED', $shipment->fresh()->status);

        $service->updateStatus($shipment, 'PICKED_UP', $operator);
        $this->assertEquals('PICKED_UP', $shipment->fresh()->status);

        $service->updateStatus($shipment, 'IN_TRANSIT', $operator);
        $this->assertEquals('IN_TRANSIT', $shipment->fresh()->status);

        $service->updateStatus($shipment, 'DELIVERED', $operator);
        $this->assertEquals('DELIVERED', $shipment->fresh()->status);

        // Terminal status cannot revert
        $this->expectException(\InvalidArgumentException::class);
        $service->updateStatus($shipment, 'IN_TRANSIT', $operator);
    }

    /**
     * Audit 5: Tracking Event Chronological Enforcement.
     */
    public function test_tracking_events_chronological_sequence(): void
    {
        $operator = User::where('role', 'operator')->first();
        $loc1 = Location::first();
        $loc2 = Location::skip(1)->first();

        // Create isolated shipment for tracking test
        $shipment = Shipment::create([
            'shipment_number'         => 'CT-AUDIT-TRACK-' . uniqid(),
            'scenario_config_id'      => ScenarioConfig::first()->id,
            'customer_id'             => User::where('role', 'customer')->first()->id,
            'carrier_id'              => Carrier::first()->id,
            'origin_location_id'      => $loc1->id,
            'destination_location_id' => $loc2->id,
            'cargo_type'              => 'Tracking Test Cargo',
            'weight_kg'               => 1000,
            'status'                  => 'IN_TRANSIT',
            'expected_departure'      => now()->subDays(5),
            'expected_arrival'        => now()->addDays(5),
        ]);

        // Add first event directly via service (bypassing web form) to establish a known baseline
        $svc = app(\App\Services\TrackingService::class);
        $baselineTime = now()->subHours(10);
        $svc->addEvent($shipment, [
            'event_type'  => 'PORT_DEPARTURE',
            'status'      => 'IN_TRANSIT',
            'location_id' => $loc1->id,
            'occurred_at' => $baselineTime->format('Y-m-d H:i:s'),
            'description' => 'Vessel departed terminal on schedule.',
        ], $operator);

        // 2nd checkpoint AFTER baseline (valid)
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'event_type'   => 'WAYPOINT_PASSAGE',
            'status'       => 'IN_TRANSIT',
            'location_id'  => $loc2->id,
            'occurred_at'  => now()->subHours(5)->format('Y-m-d H:i:s'),
            'description'  => 'Passed Malacca Strait checkpoint.',
        ])->assertSessionHasNoErrors();

        // 3rd attempt BEFORE baseline (backdated before first event) -> must be rejected
        $response = $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'event_type'   => 'INVALID_PAST_EVENT',
            'status'       => 'IN_TRANSIT',
            'location_id'  => $loc1->id,
            'occurred_at'  => $baselineTime->subHour()->format('Y-m-d H:i:s'),
            'description'  => 'Illegal backdated event attempt.',
        ]);

        $response->assertSessionHas('error');
    }

    /**
     * Audit 6: Deterministic ETA Engine and Severity Bracket Calculations.
     */
    public function test_eta_engine_mathematical_accuracy(): void
    {
        $etaService = app(EtaService::class);
        $shipment = new Shipment([
            'expected_arrival' => now()->addDays(5),
            'actual_arrival'   => null,
        ]);

        // Case A: On schedule
        $shipment->estimated_arrival = $shipment->expected_arrival->copy();
        $delayA = $etaService->calculateDelay($shipment);
        $this->assertFalse($delayA['is_delayed']);
        $this->assertEquals(0, $delayA['delay_minutes']);

        // Case B: Low delay (4 hours = 240 mins <= 360 mins)
        $shipment->estimated_arrival = $shipment->expected_arrival->copy()->addHours(4);
        $delayB = $etaService->calculateDelay($shipment);
        $this->assertTrue($delayB['is_delayed']);
        $this->assertEquals(240, $delayB['delay_minutes']);
        $this->assertEquals('LOW', $delayB['severity']);

        // Case C: Medium delay (14 hours = 840 mins <= 1440 mins)
        $shipment->estimated_arrival = $shipment->expected_arrival->copy()->addHours(14);
        $delayC = $etaService->calculateDelay($shipment);
        $this->assertTrue($delayC['is_delayed']);
        $this->assertEquals('MEDIUM', $delayC['severity']);

        // Case D: High delay (30 hours = 1800 mins > 1440 mins)
        $shipment->estimated_arrival = $shipment->expected_arrival->copy()->addHours(30);
        $delayD = $etaService->calculateDelay($shipment);
        $this->assertTrue($delayD['is_delayed']);
        $this->assertEquals('HIGH', $delayD['severity']);
    }

    /**
     * Audit 7: Exception Flagging and Resolution Workflow.
     */
    public function test_exception_lifecycle_workflow(): void
    {
        $operator = User::where('role', 'operator')->first();
        $shipment = Shipment::first();

        // Flag new exception
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity'       => 'HIGH',
            'description'    => 'Customs hold at Rotterdam port awaiting phytosanitary clearance certificate.',
        ])->assertSessionHas('success');

        $exception = ShipmentException::where('shipment_id', $shipment->id)->latest()->first();
        $this->assertEquals('CUSTOMS_HOLD', $exception->exception_type);
        $this->assertEquals('OPEN', $exception->status);

        // Resolve exception
        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", [
            'status'           => 'RESOLVED',
            'resolution_notes' => 'Certificate provided and accepted by customs authority.',
        ])->assertSessionHas('success');

        $this->assertEquals('RESOLVED', $exception->fresh()->status);
        $this->assertNotNull($exception->fresh()->resolved_at);
    }

    /**
     * Audit 8: REST API Sanctum Authentication and Response Payloads.
     */
    public function test_rest_api_endpoints_and_sanctum_authorization(): void
    {
        $admin = User::where('role', 'admin')->first();
        $token = $admin->createToken('audit-api')->plainTextToken;
        $headers = [
            'Accept'        => 'application/json',
            'Authorization' => "Bearer {$token}",
        ];

        // 1. User Profile
        $this->getJson('/api/user', $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.email', $admin->email);

        // 2. Shipments Paginated
        $this->getJson('/api/shipments', $headers)
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'total']]);

        // 3. Shipment Detail
        $shipment = Shipment::first();
        $this->getJson("/api/shipments/{$shipment->id}", $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.shipment_number', $shipment->shipment_number);

        // 4. Tracking Timeline
        $this->getJson("/api/shipments/{$shipment->id}/tracking", $headers)
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['shipment_number', 'events']]);

        // 5. Exceptions List (scoped to first shipment)
        $this->getJson("/api/shipments/{$shipment->id}/exceptions", $headers)
            ->assertStatus(200);

        // 6. Carriers
        $this->getJson('/api/carriers', $headers)
            ->assertStatus(200);

        // 7. Locations
        $this->getJson('/api/locations', $headers)
            ->assertStatus(200);
    }
}
