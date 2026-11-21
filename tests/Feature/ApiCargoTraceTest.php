<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\ScenarioConfig;
use App\Models\User;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ScenarioConfigSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiCargoTraceTest extends TestCase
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

    public function test_api_unauthenticated_request_is_rejected_with_401(): void
    {
        $response = $this->getJson('/api/shipments');
        $response->assertStatus(401);
    }

    public function test_api_login_returns_valid_sanctum_token(): void
    {
        $response = $this->postJson('/api/login', [
            'email'    => 'admin@cargotrace.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'user' => ['id', 'name', 'email', 'role'],
                    'token',
                    'token_type',
                ],
            ]);
    }

    public function test_api_user_profile_endpoint(): void
    {
        $user = User::where('email', 'admin@cargotrace.com')->first();
        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'email' => 'admin@cargotrace.com',
                    'role'  => 'admin',
                ],
            ]);
    }

    public function test_api_shipments_list_returns_paginated_json(): void
    {
        $user = User::where('email', 'operator@cargotrace.com')->first();
        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/shipments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => ['current_page', 'last_page', 'total'],
            ]);
    }

    public function test_api_customer_cannot_create_shipment_403(): void
    {
        $customer = User::where('role', 'customer')->first();
        $token = $customer->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/shipments', [
                'scenario_config_id'      => ScenarioConfig::first()->id,
                'customer_id'             => $customer->id,
                'carrier_id'              => Carrier::first()->id,
                'origin_location_id'      => Location::first()->id,
                'destination_location_id' => Location::skip(1)->first()->id,
                'cargo_type'              => 'Illegal Customer Post',
                'weight_kg'               => 100,
                'expected_departure'      => now(),
                'expected_arrival'        => now()->addDays(5),
                'items'                   => [['description' => 'Test', 'quantity' => 1, 'weight_kg' => 10]],
            ]);

        $response->assertStatus(403);
    }

    public function test_api_carrier_and_location_endpoints(): void
    {
        $user = User::where('role', 'operator')->first();
        $token = $user->createToken('test_token')->plainTextToken;

        $resCarriers = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/carriers');
        $resCarriers->assertStatus(200);

        $resLocations = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/locations');
        $resLocations->assertStatus(200);
    }
}
