<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Location;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            // Southeast Asia
            [
                'code'         => 'ID-JKT',
                'name'         => 'Port of Tanjung Priok',
                'city'         => 'Jakarta',
                'country'      => 'Indonesia',
                'country_code' => 'IDN',
                'latitude'     => -6.1044,
                'longitude'    => 106.8800,
                'type'         => 'PORT',
                'is_active'    => true,
            ],
            [
                'code'         => 'SG-SIN',
                'name'         => 'Port of Singapore',
                'city'         => 'Singapore',
                'country'      => 'Singapore',
                'country_code' => 'SGP',
                'latitude'     => 1.2644,
                'longitude'    => 103.8200,
                'type'         => 'PORT',
                'is_active'    => true,
            ],
            [
                'code'         => 'MY-KUL',
                'name'         => 'KLIA Cargo Terminal',
                'city'         => 'Kuala Lumpur',
                'country'      => 'Malaysia',
                'country_code' => 'MYS',
                'latitude'     => 2.7456,
                'longitude'    => 101.7072,
                'type'         => 'AIRPORT',
                'is_active'    => true,
            ],
            // Europe
            [
                'code'         => 'NL-AMS',
                'name'         => 'Port of Amsterdam',
                'city'         => 'Amsterdam',
                'country'      => 'Netherlands',
                'country_code' => 'NLD',
                'latitude'     => 52.3680,
                'longitude'    => 4.9036,
                'type'         => 'PORT',
                'is_active'    => true,
            ],
            [
                'code'         => 'DE-HAM',
                'name'         => 'Port of Hamburg',
                'city'         => 'Hamburg',
                'country'      => 'Germany',
                'country_code' => 'DEU',
                'latitude'     => 53.5450,
                'longitude'    => 9.9680,
                'type'         => 'PORT',
                'is_active'    => true,
            ],
            // North America
            [
                'code'         => 'US-LAX',
                'name'         => 'Port of Los Angeles',
                'city'         => 'Los Angeles',
                'country'      => 'United States',
                'country_code' => 'USA',
                'latitude'     => 33.7175,
                'longitude'    => -118.2718,
                'type'         => 'PORT',
                'is_active'    => true,
            ],
            [
                'code'         => 'US-SEA',
                'name'         => 'Port of Seattle',
                'city'         => 'Seattle',
                'country'      => 'United States',
                'country_code' => 'USA',
                'latitude'     => 47.5990,
                'longitude'    => -122.3326,
                'type'         => 'PORT',
                'is_active'    => true,
            ],
            // Australia
            [
                'code'         => 'AU-SYD',
                'name'         => 'Port Botany',
                'city'         => 'Sydney',
                'country'      => 'Australia',
                'country_code' => 'AUS',
                'latitude'     => -33.9676,
                'longitude'    => 151.1972,
                'type'         => 'PORT',
                'is_active'    => true,
            ],
            [
                'code'         => 'AU-MEL',
                'name'         => 'Port of Melbourne',
                'city'         => 'Melbourne',
                'country'      => 'Australia',
                'country_code' => 'AUS',
                'latitude'     => -37.8136,
                'longitude'    => 144.9631,
                'type'         => 'PORT',
                'is_active'    => true,
            ],
            // Hub / Customs
            [
                'code'         => 'SG-CUSTOMS',
                'name'         => 'Singapore Customs Hub',
                'city'         => 'Singapore',
                'country'      => 'Singapore',
                'country_code' => 'SGP',
                'latitude'     => 1.3521,
                'longitude'    => 103.8198,
                'type'         => 'CUSTOMS',
                'is_active'    => true,
            ],
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(['code' => $location['code']], $location);
        }
    }
}
