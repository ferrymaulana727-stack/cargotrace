<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\ScenarioConfig;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ScenarioConfigSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ShipmentLifecycleTest extends TestCase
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

    public function test_shipment_status_transition_sequence(): void
    {
        $operator = User::where('role', 'operator')->first();
        $service = app(ShipmentService::class);

        // Create a test shipment in CREATED status
        $shipment = Shipment::create([
            'shipment_number'         => 'CT-TEST-00001',
            'scenario_config_id'      => ScenarioConfig::first()->id,
            'customer_id'             => User::where('role', 'customer')->first()->id,
            'carrier_id'              => Carrier::first()->id,
            'origin_location_id'      => Location::first()->id,
            'destination_location_id' => Location::skip(1)->first()->id,
            'cargo_type'              => 'Test Goods',
            'weight_kg'               => 1000.00,
            'status'                  => 'CREATED',
            'expected_departure'      => now(),
            'expected_arrival'        => now()->addDays(5),
        ]);

        // 1. Advance CREATED -> BOOKED (allowed)
        $this->assertTrue($shipment->canTransitionTo('BOOKED'));
        $service->updateStatus($shipment, 'BOOKED', $operator);
        $this->assertEquals('BOOKED', $shipment->fresh()->status);

        // 2. Advance BOOKED -> PICKED_UP (allowed)
        $this->assertTrue($shipment->fresh()->canTransitionTo('PICKED_UP'));
        $service->updateStatus($shipment->fresh(), 'PICKED_UP', $operator);
        $this->assertEquals('PICKED_UP', $shipment->fresh()->status);

        // 3. Advance PICKED_UP -> IN_TRANSIT (allowed)
        $this->assertTrue($shipment->fresh()->canTransitionTo('IN_TRANSIT'));
        $service->updateStatus($shipment->fresh(), 'IN_TRANSIT', $operator);
        $this->assertEquals('IN_TRANSIT', $shipment->fresh()->status);

        // 4. Advance IN_TRANSIT -> DELIVERED (allowed)
        $this->assertTrue($shipment->fresh()->canTransitionTo('DELIVERED'));
        $service->updateStatus($shipment->fresh(), 'DELIVERED', $operator);
        $this->assertEquals('DELIVERED', $shipment->fresh()->status);
    }

    public function test_invalid_status_transition_is_blocked_by_backend(): void
    {
        $operator = User::where('role', 'operator')->first();
        $service = app(ShipmentService::class);

        $shipment = Shipment::create([
            'shipment_number'         => 'CT-TEST-00002',
            'scenario_config_id'      => ScenarioConfig::first()->id,
            'customer_id'             => User::where('role', 'customer')->first()->id,
            'carrier_id'              => Carrier::first()->id,
            'origin_location_id'      => Location::first()->id,
            'destination_location_id' => Location::skip(1)->first()->id,
            'cargo_type'              => 'Test Goods',
            'weight_kg'               => 1000.00,
            'status'                  => 'CREATED',
            'expected_departure'      => now(),
            'expected_arrival'        => now()->addDays(5),
        ]);

        // Attempt invalid skip: CREATED -> DELIVERED
        $this->assertFalse($shipment->canTransitionTo('DELIVERED'));

        $this->expectException(InvalidArgumentException::class);
        $service->updateStatus($shipment, 'DELIVERED', $operator);
    }

    public function test_delivered_terminal_status_cannot_be_reverted(): void
    {
        $operator = User::where('role', 'operator')->first();
        $service = app(ShipmentService::class);

        $shipment = Shipment::create([
            'shipment_number'         => 'CT-TEST-00003',
            'scenario_config_id'      => ScenarioConfig::first()->id,
            'customer_id'             => User::where('role', 'customer')->first()->id,
            'carrier_id'              => Carrier::first()->id,
            'origin_location_id'      => Location::first()->id,
            'destination_location_id' => Location::skip(1)->first()->id,
            'cargo_type'              => 'Test Goods',
            'weight_kg'               => 1000.00,
            'status'                  => 'DELIVERED',
            'expected_departure'      => now()->subDays(5),
            'expected_arrival'        => now()->subDay(),
            'actual_arrival'          => now()->subDay(),
        ]);

        // Revert attempt: DELIVERED -> IN_TRANSIT
        $this->assertFalse($shipment->canTransitionTo('IN_TRANSIT'));

        $this->expectException(InvalidArgumentException::class);
        $service->updateStatus($shipment, 'IN_TRANSIT', $operator);
    }
}
