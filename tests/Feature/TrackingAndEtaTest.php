<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\ScenarioConfig;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\TrackingService;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ScenarioConfigSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class TrackingAndEtaTest extends TestCase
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
        ]);
    }

    public function test_tracking_events_cannot_be_logged_out_of_chronological_order(): void
    {
        $operator = User::where('role', 'operator')->first();
        $trackingService = app(TrackingService::class);

        $shipment = Shipment::create([
            'shipment_number'         => 'CT-TEST-00004',
            'scenario_config_id'      => ScenarioConfig::first()->id,
            'customer_id'             => User::where('role', 'customer')->first()->id,
            'carrier_id'              => Carrier::first()->id,
            'origin_location_id'      => Location::first()->id,
            'destination_location_id' => Location::skip(1)->first()->id,
            'cargo_type'              => 'Electronics',
            'weight_kg'               => 1500.00,
            'status'                  => 'IN_TRANSIT',
            'expected_departure'      => now()->subDays(3),
            'expected_arrival'        => now()->addDays(3),
        ]);

        // Event 1: 5 hours ago
        $event1 = $trackingService->addEvent($shipment, [
            'event_type'  => 'PORT_DEPARTURE',
            'status'      => 'IN_TRANSIT',
            'description' => 'Departed origin terminal',
            'occurred_at' => now()->subHours(5),
        ], $operator);

        $this->assertDatabaseHas('tracking_events', ['id' => $event1->id]);

        // Event 2: Attempt to log with timestamp BEFORE Event 1
        $this->expectException(InvalidArgumentException::class);
        $trackingService->addEvent($shipment, [
            'event_type'  => 'INVALID_EARLIER_EVENT',
            'status'      => 'PICKED_UP',
            'description' => 'Retroactive timestamp attempt',
            'occurred_at' => now()->subHours(10), // Earlier than event 1!
        ], $operator);
    }

    public function test_eta_delay_calculation_and_severity_thresholds(): void
    {
        $etaService = app(EtaService::class);
        $scenario = ScenarioConfig::where('code', 'GROUP_A')->first(); // 12h threshold

        $shipment = new Shipment([
            'expected_arrival' => now(),
        ]);
        $shipment->setRelation('scenarioConfig', $scenario);

        // Case 1: Estimated = Expected (On schedule)
        $shipment->estimated_arrival = now();
        $res1 = $etaService->calculateDelay($shipment);
        $this->assertFalse($res1['is_delayed']);
        $this->assertEquals(0, $res1['delay_minutes']);

        // Case 2: Delay 3 hours -> LOW severity (0-6 hours)
        $shipment->estimated_arrival = now()->addHours(3);
        $res2 = $etaService->calculateDelay($shipment);
        $this->assertTrue($res2['is_delayed']);
        $this->assertEquals('LOW', $res2['severity']);

        // Case 3: Delay 12 hours -> MEDIUM severity (>6 to 24 hours)
        $shipment->estimated_arrival = now()->addHours(12);
        $res3 = $etaService->calculateDelay($shipment);
        $this->assertTrue($res3['is_delayed']);
        $this->assertEquals('MEDIUM', $res3['severity']);

        // Case 4: Delay 30 hours -> HIGH severity (>24 hours)
        $shipment->estimated_arrival = now()->addHours(30);
        $res4 = $etaService->calculateDelay($shipment);
        $this->assertTrue($res4['is_delayed']);
        $this->assertEquals('HIGH', $res4['severity']);
    }
}
