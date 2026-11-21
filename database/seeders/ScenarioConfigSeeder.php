<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ScenarioConfig;

class ScenarioConfigSeeder extends Seeder
{
    public function run(): void
    {
        $scenarios = [
            [
                'code'                   => 'GROUP_A',
                'name'                   => 'Southeast Asia to Europe',
                'route_description'      => 'Southeast Asia → Europe',
                'delay_threshold_hours'  => 12,
                'primary_exception_type' => 'CUSTOMS_HOLD',
                'kpi_metric_name'        => 'On-time Delivery Rate',
                'description'            => 'High-frequency trade route with strict customs at EU entry points.',
            ],
            [
                'code'                   => 'GROUP_B',
                'name'                   => 'Asia to North America',
                'route_description'      => 'Asia → North America',
                'delay_threshold_hours'  => 18,
                'primary_exception_type' => 'WEATHER_DELAY',
                'kpi_metric_name'        => 'Average Delay Duration',
                'description'            => 'Trans-Pacific route exposed to seasonal weather disruptions.',
            ],
            [
                'code'                   => 'GROUP_C',
                'name'                   => 'Southeast Asia to Australia',
                'route_description'      => 'Southeast Asia → Australia',
                'delay_threshold_hours'  => 24,
                'primary_exception_type' => 'DOCUMENTATION_ISSUE',
                'kpi_metric_name'        => 'Exception Resolution Time',
                'description'            => 'Regional route with strict biosecurity and import documentation requirements.',
            ],
        ];

        foreach ($scenarios as $scenario) {
            ScenarioConfig::updateOrCreate(['code' => $scenario['code']], $scenario);
        }
    }
}