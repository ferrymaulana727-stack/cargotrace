<?php

namespace Tests\Feature;

use App\Models\ScenarioConfig;
use App\Models\Shipment;
use App\Models\User;
use App\Services\TrackingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CargoTraceCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_cannot_assign_privileged_roles_and_logout_revokes_token(): void
    {
        $registration = $this->postJson('/api/register', [
            'name' => 'Test customer',
            'email' => 'new.customer@example.test',
            'password' => 'Testing-pass-190',
            'password_confirmation' => 'Testing-pass-190',
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('data.user.role', 'customer');

        $token = $registration->json('data.token');
        $this->postJson('/api/logout', [], ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_can_change_threshold_and_customer_cannot(): void
    {
        $this->seed(DatabaseSeeder::class);
        $scenario = ScenarioConfig::where('code', 'GROUP_A')->firstOrFail();
        $payload = ['delay_threshold_hours' => 15, 'route_description' => $scenario->route_description,
            'primary_exception_type' => $scenario->primary_exception_type];

        $this->actingAs(User::where('role', 'customer')->firstOrFail())
            ->patch(route('administration.scenarios.update', $scenario), $payload)->assertForbidden();
        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->get(route('administration.index'))->assertOk();
        $this->patch(route('administration.scenarios.update', $scenario), $payload)->assertRedirect();
        $this->assertSame(15, $scenario->fresh()->delay_threshold_hours);
    }

    public function test_each_scenario_applies_its_own_threshold_and_can_be_filtered(): void
    {
        $this->seed(DatabaseSeeder::class);
        $operator = User::where('role', 'operator')->firstOrFail();
        $headers = ['Authorization' => 'Bearer '.$operator->createToken('test')->plainTextToken];

        foreach (['GROUP_A' => 12, 'GROUP_B' => 18, 'GROUP_C' => 24] as $code => $hours) {
            $scenario = ScenarioConfig::where('code', $code)->firstOrFail();
            $shipment = $scenario->shipments()->whereNull('actual_arrival')->firstOrFail();
            foreach ([0, 1] as $extra) {
                $this->patchJson("/api/shipments/{$shipment->id}", [
                    'estimated_arrival' => $shipment->expected_arrival->copy()->addHours($hours)->addMinutes($extra)->toDateTimeString(),
                ], $headers)->assertOk();
                $fresh = $shipment->fresh();
                $this->assertSame($hours * 60 + $extra, $fresh->delay_duration_minutes);
                $this->assertSame($extra === 1, $fresh->exceedsScenarioThreshold());
            }

            $this->getJson("/api/shipments?scenario_config_id={$scenario->id}&per_page=1", $headers)
                ->assertOk()->assertJsonPath('meta.per_page', 1)->assertJsonPath('data.0.scenario_config_id', $scenario->id);
        }
    }

    public function test_tracking_rejects_events_inserted_between_existing_checkpoints(): void
    {
        $this->seed(DatabaseSeeder::class);
        $shipment = Shipment::where('status', 'IN_TRANSIT')->firstOrFail();
        $operator = User::where('role', 'operator')->firstOrFail();
        $latest = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->firstOrFail();
        $count = $shipment->trackingEvents()->count();
        $this->assertGreaterThan(1, $count);

        try {
            app(TrackingService::class)->addEvent($shipment, [
                'occurred_at' => $latest->occurred_at->copy()->subMinute(),
                'event_type' => 'WAYPOINT', 'status' => 'IN_TRANSIT',
                'description' => 'Out of order waypoint',
            ], $operator);
            $this->fail('An older checkpoint was accepted.');
        } catch (\InvalidArgumentException) {
            $this->assertSame($count, $shipment->trackingEvents()->count());
        }
    }

    public function test_api_errors_and_master_data_use_the_expected_contract(): void
    {
        $this->get('/api/shipments')->assertUnauthorized()->assertJsonPath('success', false);
        $operator = User::factory()->create(['role' => 'operator']);
        $admin = User::factory()->create(['role' => 'admin']);
        $carrier = ['code' => 'TST', 'name' => 'Test Carrier', 'type' => 'SHIPPING'];
        $location = [
            'code' => 'TST-LOC', 'name' => 'Test Port', 'city' => 'Test City',
            'country' => 'Indonesia', 'country_code' => 'IDN', 'type' => 'PORT',
            'latitude' => 0, 'longitude' => 0,
        ];
        $this->actingAs($operator)->postJson('/api/carriers', $carrier)->assertForbidden();
        $this->postJson('/api/locations', $location)->assertForbidden();
        $this->actingAs($admin)->postJson('/api/carriers', $carrier)->assertCreated();
        $this->postJson('/api/locations', $location)->assertCreated();
        $this->postJson('/api/carriers', $carrier)->assertUnprocessable()
            ->assertJsonPath('success', false)->assertJsonValidationErrors('code');
        $this->getJson('/api/does-not-exist')->assertNotFound()
            ->assertJsonPath('success', false)->assertJsonMissingPath('trace');
    }

    public function test_weather_handles_empty_payload(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => []])]);
        $weather = app(\App\Services\ExternalApiService::class)->getWeather(0, 0);
        $this->assertFalse($weather['available']);
    }
}
