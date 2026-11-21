<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ScenarioConfigSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerIsolationTest extends TestCase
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

    public function test_customer_can_view_their_own_shipment(): void
    {
        $cust1 = User::where('email', 'customer1@cargotrace.com')->first();
        $this->actingAs($cust1);

        $ownShipment = Shipment::where('customer_id', $cust1->id)->first();
        $this->assertNotNull($ownShipment);

        $response = $this->get(route('shipments.show', $ownShipment->id));
        $response->assertStatus(200);
        $response->assertSee($ownShipment->shipment_number);
    }

    public function test_customer_cannot_view_other_customers_shipment(): void
    {
        $cust1 = User::where('email', 'customer1@cargotrace.com')->first();
        $cust2 = User::where('email', 'customer2@cargotrace.com')->first();

        $this->actingAs($cust1);

        // Find a shipment belonging to customer 2
        $otherShipment = Shipment::where('customer_id', $cust2->id)->first();
        $this->assertNotNull($otherShipment);

        $response = $this->get(route('shipments.show', $otherShipment->id));
        $response->assertStatus(403);
    }

    public function test_customer_cannot_create_or_delete_shipments(): void
    {
        $cust1 = User::where('email', 'customer1@cargotrace.com')->first();
        $this->actingAs($cust1);

        // Cannot view create page
        $this->get(route('shipments.create'))->assertStatus(403);

        // Cannot delete shipment
        $shipment = Shipment::first();
        $this->delete(route('shipments.destroy', $shipment->id))->assertStatus(403);
    }
}
