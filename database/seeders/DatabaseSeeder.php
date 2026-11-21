<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ScenarioConfigSeeder::class,
            CarrierSeeder::class,
            LocationSeeder::class,
            UserSeeder::class,
            ShipmentSeeder::class,
        ]);
    }
}
