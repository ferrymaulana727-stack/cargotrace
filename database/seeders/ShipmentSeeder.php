<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\ScenarioConfig;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        // Load reference data
        $scenarioA = ScenarioConfig::where('code', 'GROUP_A')->firstOrFail();
        $scenarioB = ScenarioConfig::where('code', 'GROUP_B')->firstOrFail();
        $scenarioC = ScenarioConfig::where('code', 'GROUP_C')->firstOrFail();

        $maersk    = Carrier::where('code', 'MAERSK')->firstOrFail();
        $msc       = Carrier::where('code', 'MSC')->firstOrFail();
        $dhl       = Carrier::where('code', 'DHL')->firstOrFail();
        $fedex     = Carrier::where('code', 'FEDEX')->firstOrFail();
        $evergreen = Carrier::where('code', 'EVERGREEN')->firstOrFail();

        $jakarta   = Location::where('code', 'ID-JKT')->firstOrFail();
        $singapore = Location::where('code', 'SG-SIN')->firstOrFail();
        $amsterdam = Location::where('code', 'NL-AMS')->firstOrFail();
        $hamburg   = Location::where('code', 'DE-HAM')->firstOrFail();
        $losAngeles= Location::where('code', 'US-LAX')->firstOrFail();
        $seattle   = Location::where('code', 'US-SEA')->firstOrFail();
        $sydney    = Location::where('code', 'AU-SYD')->firstOrFail();
        $melbourne = Location::where('code', 'AU-MEL')->firstOrFail();
        $kl        = Location::where('code', 'MY-KUL')->firstOrFail();
        $sgCustoms = Location::where('code', 'SG-CUSTOMS')->firstOrFail();

        $admin    = User::where('email', 'admin@cargotrace.com')->firstOrFail();
        $operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $cust1    = User::where('email', 'customer1@cargotrace.com')->firstOrFail();
        $cust2    = User::where('email', 'customer2@cargotrace.com')->firstOrFail();
        $cust3    = User::where('email', 'customer3@cargotrace.com')->firstOrFail();

        // -------------------------------------------------------------------------
        // GROUP_A: Southeast Asia → Europe (2 shipments)
        // -------------------------------------------------------------------------

        // Shipment A1 — Delivered on time
        DB::transaction(function () use (
            $scenarioA, $maersk, $jakarta, $amsterdam, $cust1, $operator, $admin, $sgCustoms
        ) {
            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => 'CT-2026-00001'],
                [
                    'scenario_config_id'      => $scenarioA->id,
                    'customer_id'             => $cust1->id,
                    'carrier_id'              => $maersk->id,
                    'origin_location_id'      => $jakarta->id,
                    'destination_location_id' => $amsterdam->id,
                    'cargo_type'              => 'Electronics',
                    'weight_kg'               => 12500.00,
                    'volume_cbm'              => 48.500,
                    'status'                  => 'DELIVERED',
                    'expected_departure'      => '2026-10-01 08:00:00',
                    'expected_arrival'        => '2026-10-28 18:00:00',
                    'estimated_arrival'       => '2026-10-28 18:00:00',
                    'actual_arrival'          => '2026-10-28 16:30:00',
                    'is_delayed'              => false,
                    'delay_duration_minutes'  => 0,
                    'notes'                   => 'Smooth transit via Singapore hub. Customs cleared without issues.',
                ]
            );

            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Laptop Computers'],
                [
                    'description'    => 'Consumer-grade laptops, 15.6 inch',
                    'quantity'       => 500,
                    'weight_kg'      => 7500.00,
                    'hs_code'        => '8471.30',
                    'declared_value' => 350000.00,
                    'currency'       => 'USD',
                ]
            );
            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Mobile Accessories'],
                [
                    'description'    => 'Chargers, cables, and cases',
                    'quantity'       => 2000,
                    'weight_kg'      => 5000.00,
                    'hs_code'        => '8544.42',
                    'declared_value' => 45000.00,
                    'currency'       => 'USD',
                ]
            );

            $events = [
                ['location_id' => $jakarta->id,   'status' => 'PICKED_UP',  'event_type' => 'DEPARTURE',      'description' => 'Cargo picked up from Jakarta warehouse and loaded onto vessel.', 'occurred_at' => '2026-10-01 10:30:00'],
                ['location_id' => $sgCustoms->id, 'status' => 'IN_TRANSIT', 'event_type' => 'CUSTOMS_CHECK',  'description' => 'Customs inspection completed at Singapore hub. All documents in order.', 'occurred_at' => '2026-10-04 14:00:00'],
                ['location_id' => null,            'status' => 'IN_TRANSIT', 'event_type' => 'AT_SEA',         'description' => 'Vessel passing through Strait of Malacca, en route to Suez Canal.', 'occurred_at' => '2026-10-10 06:00:00'],
                ['location_id' => null,            'status' => 'IN_TRANSIT', 'event_type' => 'AT_SEA',         'description' => 'Vessel transiting Suez Canal successfully.', 'occurred_at' => '2026-10-20 12:00:00'],
                ['location_id' => $amsterdam->id, 'status' => 'DELIVERED',  'event_type' => 'ARRIVAL',        'description' => 'Cargo arrived at Port of Amsterdam. Consignee notified.', 'occurred_at' => '2026-10-28 16:30:00'],
            ];
            foreach ($events as $e) {
                TrackingEvent::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'event_type' => $e['event_type'], 'occurred_at' => $e['occurred_at']],
                    array_merge($e, ['shipment_id' => $shipment->id, 'created_by' => $operator->id])
                );
            }
        });

        // Shipment A2 — Delayed due to customs hold (has exception)
        DB::transaction(function () use (
            $scenarioA, $msc, $singapore, $hamburg, $cust2, $operator, $admin, $sgCustoms
        ) {
            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => 'CT-2026-00002'],
                [
                    'scenario_config_id'      => $scenarioA->id,
                    'customer_id'             => $cust2->id,
                    'carrier_id'              => $msc->id,
                    'origin_location_id'      => $singapore->id,
                    'destination_location_id' => $hamburg->id,
                    'cargo_type'              => 'Textiles',
                    'weight_kg'               => 8200.00,
                    'volume_cbm'              => 62.000,
                    'status'                  => 'IN_TRANSIT',
                    'expected_departure'      => '2026-10-05 09:00:00',
                    'expected_arrival'        => '2026-11-01 12:00:00',
                    'estimated_arrival'       => '2026-11-05 12:00:00',
                    'actual_arrival'          => null,
                    'is_delayed'              => true,
                    'delay_duration_minutes'  => 5760, // 4 days
                    'delay_severity'          => 'HIGH',
                    'delay_reason'            => 'CUSTOMS_HOLD at EU entry point. Missing import licenses for specific fabric categories.',
                    'notes'                   => 'Customer notified. Waiting for documentation from shipper.',
                ]
            );

            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Cotton Fabric Rolls'],
                [
                    'description'    => 'Premium cotton fabric, various colors',
                    'quantity'       => 1200,
                    'weight_kg'      => 6000.00,
                    'hs_code'        => '5208.21',
                    'declared_value' => 180000.00,
                    'currency'       => 'USD',
                ]
            );
            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Synthetic Yarn'],
                [
                    'description'    => 'Polyester yarn spools',
                    'quantity'       => 800,
                    'weight_kg'      => 2200.00,
                    'hs_code'        => '5402.33',
                    'declared_value' => 42000.00,
                    'currency'       => 'USD',
                ]
            );

            $events = [
                ['location_id' => $singapore->id, 'status' => 'PICKED_UP',  'event_type' => 'DEPARTURE',     'description' => 'Cargo departed Singapore. All export docs cleared.', 'occurred_at' => '2026-10-05 11:00:00'],
                ['location_id' => null,            'status' => 'IN_TRANSIT', 'event_type' => 'AT_SEA',        'description' => 'Vessel in Indian Ocean, proceeding to Suez.', 'occurred_at' => '2026-10-15 08:00:00'],
                ['location_id' => $hamburg->id,   'status' => 'IN_TRANSIT', 'event_type' => 'CUSTOMS_CHECK', 'description' => 'Cargo detained at Hamburg customs pending import license verification.', 'occurred_at' => '2026-11-01 09:00:00'],
            ];
            foreach ($events as $e) {
                TrackingEvent::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'event_type' => $e['event_type'], 'occurred_at' => $e['occurred_at']],
                    array_merge($e, ['shipment_id' => $shipment->id, 'created_by' => $operator->id])
                );
            }

            // Exception: customs hold
            ShipmentException::firstOrCreate(
                ['shipment_id' => $shipment->id, 'exception_type' => 'CUSTOMS_HOLD', 'detected_at' => '2026-11-01 09:30:00'],
                [
                    'shipment_id'      => $shipment->id,
                    'reported_by'      => $operator->id,
                    'exception_type'   => 'CUSTOMS_HOLD',
                    'severity'         => 'HIGH',
                    'status'           => 'INVESTIGATING',
                    'description'      => 'Hamburg customs authority flagged missing import license for synthetic yarn category. Cargo held pending document submission.',
                    'resolution_notes' => 'Contacted shipper in Singapore for supplementary documents. Expected resolution in 5 business days.',
                    'detected_at'      => '2026-11-01 09:30:00',
                    'resolved_at'      => null,
                ]
            );
        });

        // -------------------------------------------------------------------------
        // GROUP_B: Asia → North America (2 shipments)
        // -------------------------------------------------------------------------

        // Shipment B1 — In transit, weather delay (has exception)
        DB::transaction(function () use (
            $scenarioB, $evergreen, $singapore, $losAngeles, $cust1, $operator, $seattle
        ) {
            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => 'CT-2026-00003'],
                [
                    'scenario_config_id'      => $scenarioB->id,
                    'customer_id'             => $cust1->id,
                    'carrier_id'              => $evergreen->id,
                    'origin_location_id'      => $singapore->id,
                    'destination_location_id' => $losAngeles->id,
                    'cargo_type'              => 'Automotive Parts',
                    'weight_kg'               => 24000.00,
                    'volume_cbm'              => 95.200,
                    'status'                  => 'IN_TRANSIT',
                    'expected_departure'      => '2026-10-10 07:00:00',
                    'expected_arrival'        => '2026-11-02 18:00:00',
                    'estimated_arrival'       => '2026-11-07 18:00:00',
                    'actual_arrival'          => null,
                    'is_delayed'              => true,
                    'delay_duration_minutes'  => 7200, // 5 days
                    'delay_severity'          => 'MEDIUM',
                    'delay_reason'            => 'Severe Pacific storm forced vessel to take longer southern route.',
                    'notes'                   => 'Vessel re-routing around Typhoon Mawar. ETA updated.',
                ]
            );

            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Engine Components'],
                [
                    'description'    => 'Precision-machined engine parts for passenger vehicles',
                    'quantity'       => 350,
                    'weight_kg'      => 15000.00,
                    'hs_code'        => '8409.91',
                    'declared_value' => 420000.00,
                    'currency'       => 'USD',
                ]
            );
            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Transmission Units'],
                [
                    'description'    => 'Automatic transmission assemblies',
                    'quantity'       => 100,
                    'weight_kg'      => 9000.00,
                    'hs_code'        => '8708.40',
                    'declared_value' => 380000.00,
                    'currency'       => 'USD',
                ]
            );

            $events = [
                ['location_id' => $singapore->id,  'status' => 'PICKED_UP',  'event_type' => 'DEPARTURE',     'description' => 'Vessel departed Singapore with full cargo load.', 'occurred_at' => '2026-10-10 09:00:00'],
                ['location_id' => null,             'status' => 'IN_TRANSIT', 'event_type' => 'AT_SEA',        'description' => 'Vessel crossing Philippine Sea. Weather deteriorating.', 'occurred_at' => '2026-10-18 14:00:00'],
                ['location_id' => null,             'status' => 'IN_TRANSIT', 'event_type' => 'WEATHER_ALERT', 'description' => 'Typhoon Mawar detected on direct route. Vessel diverting south.', 'occurred_at' => '2026-10-20 06:00:00'],
                ['location_id' => null,             'status' => 'IN_TRANSIT', 'event_type' => 'AT_SEA',        'description' => 'Vessel on alternative route. Cargo intact. ETA revised.', 'occurred_at' => '2026-10-28 10:00:00'],
            ];
            foreach ($events as $e) {
                TrackingEvent::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'event_type' => $e['event_type'], 'occurred_at' => $e['occurred_at']],
                    array_merge($e, ['shipment_id' => $shipment->id, 'created_by' => $operator->id])
                );
            }

            // Exception: weather delay
            ShipmentException::firstOrCreate(
                ['shipment_id' => $shipment->id, 'exception_type' => 'WEATHER_DELAY', 'detected_at' => '2026-10-20 06:30:00'],
                [
                    'shipment_id'    => $shipment->id,
                    'reported_by'    => $operator->id,
                    'exception_type' => 'WEATHER_DELAY',
                    'severity'       => 'MEDIUM',
                    'status'         => 'OPEN',
                    'description'    => 'Typhoon Mawar on direct trans-Pacific route. Vessel forced to divert via southern corridor, adding approximately 5 days to ETA.',
                    'detected_at'    => '2026-10-20 06:30:00',
                ]
            );
        });

        // Shipment B2 — Delivered successfully
        DB::transaction(function () use (
            $scenarioB, $dhl, $kl, $seattle, $cust3, $operator
        ) {
            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => 'CT-2026-00004'],
                [
                    'scenario_config_id'      => $scenarioB->id,
                    'customer_id'             => $cust3->id,
                    'carrier_id'              => $dhl->id,
                    'origin_location_id'      => $kl->id,
                    'destination_location_id' => $seattle->id,
                    'cargo_type'              => 'Pharmaceutical Supplies',
                    'weight_kg'               => 3800.00,
                    'volume_cbm'              => 18.600,
                    'status'                  => 'DELIVERED',
                    'expected_departure'      => '2026-09-15 06:00:00',
                    'expected_arrival'        => '2026-09-20 22:00:00',
                    'estimated_arrival'       => '2026-09-20 22:00:00',
                    'actual_arrival'          => '2026-09-20 19:45:00',
                    'is_delayed'              => false,
                    'delay_duration_minutes'  => 0,
                    'notes'                   => 'Air freight. Temperature-controlled. Delivered ahead of schedule.',
                ]
            );

            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Medical Equipment'],
                [
                    'description'    => 'Diagnostic imaging equipment components',
                    'quantity'       => 25,
                    'weight_kg'      => 2500.00,
                    'hs_code'        => '9018.90',
                    'declared_value' => 750000.00,
                    'currency'       => 'USD',
                ]
            );
            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Lab Consumables'],
                [
                    'description'    => 'Sterile lab supplies and reagents',
                    'quantity'       => 500,
                    'weight_kg'      => 1300.00,
                    'hs_code'        => '3822.00',
                    'declared_value' => 85000.00,
                    'currency'       => 'USD',
                ]
            );

            $events = [
                ['location_id' => $kl->id,     'status' => 'PICKED_UP',  'event_type' => 'DEPARTURE', 'description' => 'Air freight loaded at KLIA. Temperature monitoring active.', 'occurred_at' => '2026-09-15 08:30:00'],
                ['location_id' => null,         'status' => 'IN_TRANSIT', 'event_type' => 'IN_FLIGHT', 'description' => 'Aircraft en route via Pacific corridor. All cargo conditions nominal.', 'occurred_at' => '2026-09-18 14:00:00'],
                ['location_id' => $seattle->id, 'status' => 'DELIVERED',  'event_type' => 'ARRIVAL',   'description' => 'Cargo arrived Seattle-Tacoma. Customs cleared. Consignee notified.', 'occurred_at' => '2026-09-20 19:45:00'],
            ];
            foreach ($events as $e) {
                TrackingEvent::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'event_type' => $e['event_type'], 'occurred_at' => $e['occurred_at']],
                    array_merge($e, ['shipment_id' => $shipment->id, 'created_by' => $operator->id])
                );
            }
        });

        // -------------------------------------------------------------------------
        // GROUP_C: Southeast Asia → Australia (2 shipments)
        // -------------------------------------------------------------------------

        // Shipment C1 — Documentation issue (has exception)
        DB::transaction(function () use (
            $scenarioC, $maersk, $jakarta, $sydney, $cust2, $operator, $admin
        ) {
            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => 'CT-2026-00005'],
                [
                    'scenario_config_id'      => $scenarioC->id,
                    'customer_id'             => $cust2->id,
                    'carrier_id'              => $maersk->id,
                    'origin_location_id'      => $jakarta->id,
                    'destination_location_id' => $sydney->id,
                    'cargo_type'              => 'Agricultural Products',
                    'weight_kg'               => 15000.00,
                    'volume_cbm'              => 110.000,
                    'status'                  => 'IN_TRANSIT',
                    'expected_departure'      => '2026-10-20 07:00:00',
                    'expected_arrival'        => '2026-11-05 10:00:00',
                    'estimated_arrival'       => '2026-11-12 10:00:00',
                    'actual_arrival'          => null,
                    'is_delayed'              => true,
                    'delay_duration_minutes'  => 10080, // 7 days
                    'delay_severity'          => 'HIGH',
                    'delay_reason'            => 'DOCUMENTATION_ISSUE: Missing Australian biosecurity phytosanitary certificates for plant-based goods.',
                    'notes'                   => 'Australian Border Force holding cargo pending document review. Shipper coordinating with AQIS.',
                ]
            );

            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Tropical Hardwood Timber'],
                [
                    'description'    => 'Certified sustainable teak timber planks',
                    'quantity'       => 800,
                    'weight_kg'      => 10000.00,
                    'hs_code'        => '4407.29',
                    'declared_value' => 160000.00,
                    'currency'       => 'USD',
                ]
            );
            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Spice Products'],
                [
                    'description'    => 'Packaged cloves, nutmeg, and pepper',
                    'quantity'       => 2000,
                    'weight_kg'      => 5000.00,
                    'hs_code'        => '0908.11',
                    'declared_value' => 95000.00,
                    'currency'       => 'USD',
                ]
            );

            $events = [
                ['location_id' => $jakarta->id, 'status' => 'PICKED_UP',  'event_type' => 'DEPARTURE',          'description' => 'Vessel departed Jakarta. Export docs verified by customs.', 'occurred_at' => '2026-10-20 09:00:00'],
                ['location_id' => null,          'status' => 'IN_TRANSIT', 'event_type' => 'AT_SEA',             'description' => 'Vessel in Banda Sea, en route to Sydney.', 'occurred_at' => '2026-10-28 08:00:00'],
                ['location_id' => $sydney->id,   'status' => 'IN_TRANSIT', 'event_type' => 'BIOSECURITY_CHECK', 'description' => 'Australian biosecurity inspection initiated. Phytosanitary certificate requested.', 'occurred_at' => '2026-11-05 10:30:00'],
            ];
            foreach ($events as $e) {
                TrackingEvent::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'event_type' => $e['event_type'], 'occurred_at' => $e['occurred_at']],
                    array_merge($e, ['shipment_id' => $shipment->id, 'created_by' => $operator->id])
                );
            }

            // Exception: documentation issue
            ShipmentException::firstOrCreate(
                ['shipment_id' => $shipment->id, 'exception_type' => 'DOCUMENTATION_ISSUE', 'detected_at' => '2026-11-05 11:00:00'],
                [
                    'shipment_id'      => $shipment->id,
                    'reported_by'      => $admin->id,
                    'exception_type'   => 'DOCUMENTATION_ISSUE',
                    'severity'         => 'HIGH',
                    'status'           => 'INVESTIGATING',
                    'description'      => 'Australian Biosecurity requirement: phytosanitary certificate for plant-based products (teak timber and spices) not found in cargo manifest. Cargo held at Port Botany quarantine bay.',
                    'resolution_notes' => 'Working with Indonesian Agricultural Quarantine Agency (BARANTAN) to issue retroactive certificate. Legal counsel reviewing AQIS requirements.',
                    'detected_at'      => '2026-11-05 11:00:00',
                    'resolved_at'      => null,
                ]
            );
        });

        // Shipment C2 — Booked, en route
        DB::transaction(function () use (
            $scenarioC, $fedex, $singapore, $melbourne, $cust3, $operator
        ) {
            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => 'CT-2026-00006'],
                [
                    'scenario_config_id'      => $scenarioC->id,
                    'customer_id'             => $cust3->id,
                    'carrier_id'              => $fedex->id,
                    'origin_location_id'      => $singapore->id,
                    'destination_location_id' => $melbourne->id,
                    'cargo_type'              => 'Consumer Electronics',
                    'weight_kg'               => 5200.00,
                    'volume_cbm'              => 22.800,
                    'status'                  => 'BOOKED',
                    'expected_departure'      => '2026-11-25 08:00:00',
                    'expected_arrival'        => '2026-11-28 20:00:00',
                    'estimated_arrival'       => '2026-11-28 20:00:00',
                    'actual_arrival'          => null,
                    'is_delayed'              => false,
                    'delay_duration_minutes'  => 0,
                    'notes'                   => 'Air freight. All export and import docs pre-cleared. High-value electronics insured.',
                ]
            );

            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Smart TV Units'],
                [
                    'description'    => '65-inch OLED smart televisions',
                    'quantity'       => 120,
                    'weight_kg'      => 3600.00,
                    'hs_code'        => '8528.72',
                    'declared_value' => 240000.00,
                    'currency'       => 'USD',
                ]
            );
            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => 'Gaming Consoles'],
                [
                    'description'    => 'Next-gen gaming console units',
                    'quantity'       => 200,
                    'weight_kg'      => 1600.00,
                    'hs_code'        => '9504.50',
                    'declared_value' => 120000.00,
                    'currency'       => 'USD',
                ]
            );

            $events = [
                ['location_id' => $singapore->id, 'status' => 'BOOKED', 'event_type' => 'BOOKING_CONFIRMED', 'description' => 'Shipment booked with FedEx. Flight slot confirmed for 25 Nov. All documents pre-submitted to Australian customs.', 'occurred_at' => '2026-11-18 10:00:00'],
            ];
            foreach ($events as $e) {
                TrackingEvent::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'event_type' => $e['event_type'], 'occurred_at' => $e['occurred_at']],
                    array_merge($e, ['shipment_id' => $shipment->id, 'created_by' => $operator->id])
                );
            }
        });

        // --- Verify counts ---
        $this->command->info('=== Seeding Verification ===');
        $this->command->info('Scenario Configs : ' . ScenarioConfig::count());
        $this->command->info('Carriers         : ' . Carrier::count());
        $this->command->info('Locations        : ' . Location::count());
        $this->command->info('Users            : ' . User::count());
        $this->command->info('Shipments        : ' . Shipment::count());
        $this->command->info('Shipment Items   : ' . ShipmentItem::count());
        $this->command->info('Tracking Events  : ' . TrackingEvent::count());
        $this->command->info('Exceptions       : ' . ShipmentException::count());
    }
}
