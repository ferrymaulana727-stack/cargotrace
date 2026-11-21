<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Carrier;

class CarrierSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            [
                'code'          => 'MAERSK',
                'name'          => 'Maersk Line',
                'type'          => 'SHIPPING',
                'contact_email' => 'ops@maersk.com',
                'contact_phone' => '+45-33-63-33-63',
                'website'       => 'https://www.maersk.com',
            ],
            [
                'code'          => 'MSC',
                'name'          => 'Mediterranean Shipping Company',
                'type'          => 'SHIPPING',
                'contact_email' => 'ops@msc.com',
                'contact_phone' => '+41-22-703-8888',
                'website'       => 'https://www.msc.com',
            ],
            [
                'code'          => 'DHL',
                'name'          => 'DHL Global Forwarding',
                'type'          => 'AIR',
                'contact_email' => 'ops@dhl.com',
                'contact_phone' => '+49-228-18200',
                'website'       => 'https://www.dhl.com',
            ],
            [
                'code'          => 'FEDEX',
                'name'          => 'FedEx International',
                'type'          => 'AIR',
                'contact_email' => 'ops@fedex.com',
                'contact_phone' => '+1-800-463-3339',
                'website'       => 'https://www.fedex.com',
            ],
            [
                'code'          => 'EVERGREEN',
                'name'          => 'Evergreen Marine Corporation',
                'type'          => 'SHIPPING',
                'contact_email' => 'ops@evergreen-marine.com',
                'contact_phone' => '+886-2-2505-7766',
                'website'       => 'https://www.evergreen-marine.com',
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(['code' => $carrier['code']], $carrier);
        }
    }
}