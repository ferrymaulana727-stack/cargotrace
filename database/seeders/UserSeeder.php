<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'     => 'Admin CargoTrace',
                'email'    => 'admin@cargotrace.com',
                'password' => Hash::make('password'),
                'role'     => 'admin',
            ],
            [
                'name'     => 'Operator Logistics',
                'email'    => 'operator@cargotrace.com',
                'password' => Hash::make('password'),
                'role'     => 'operator',
            ],
            [
                'name'     => 'PT Maju Jaya Ekspor',
                'email'    => 'customer1@cargotrace.com',
                'password' => Hash::make('password'),
                'role'     => 'customer',
            ],
            [
                'name'     => 'Global Trade Corp',
                'email'    => 'customer2@cargotrace.com',
                'password' => Hash::make('password'),
                'role'     => 'customer',
            ],
            [
                'name'     => 'AsiaPac Merchants Ltd',
                'email'    => 'customer3@cargotrace.com',
                'password' => Hash::make('password'),
                'role'     => 'customer',
            ],
        ];

        foreach ($users as $user) {
            if (app()->environment('production')) {
                $user['password'] = Hash::make(\Illuminate\Support\Str::random(48));
                User::firstOrCreate(['email' => $user['email']], $user);
                continue;
            }
            User::updateOrCreate(['email' => $user['email']], $user);
        }
    }
}
