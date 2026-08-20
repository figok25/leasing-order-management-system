<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::updateOrCreate(
            ['id' => 1],
            [
                'dealer_name' => 'Dealer Motor Jaya',
                'logo_path' => null,
                'address' => 'Jl. Contoh Raya No. 123, Malang, Jawa Timur',
                'phone' => '0341-1234567',
                'email' => 'info@dealermotorjaya.test',
                'order_number_format' => 'ORD{0000}',
            ]
        );
    }
}
