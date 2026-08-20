<?php

namespace Database\Seeders;

use App\Models\Leasing;
use Illuminate\Database\Seeder;

class LeasingSeeder extends Seeder
{
    public function run(): void
    {
        $leasings = [
            [
                'code' => 'FIF',
                'name' => 'FIFGROUP',
                'pic_name' => 'Budi Santoso',
                'phone' => '021-5000001',
                'email' => 'pic.fif@example.com',
            ],
            [
                'code' => 'ADIRA',
                'name' => 'Adira Finance',
                'pic_name' => 'Siti Aminah',
                'phone' => '021-5000002',
                'email' => 'pic.adira@example.com',
            ],
            [
                'code' => 'WOM',
                'name' => 'WOM Finance',
                'pic_name' => 'Rudi Hartono',
                'phone' => '021-5000003',
                'email' => 'pic.wom@example.com',
            ],
            [
                'code' => 'BAF',
                'name' => 'BAF (Bussan Auto Finance)',
                'pic_name' => 'Dewi Lestari',
                'phone' => '021-5000004',
                'email' => 'pic.baf@example.com',
            ],
            [
                'code' => 'MEGA',
                'name' => 'Mega Finance',
                'pic_name' => 'Andi Wijaya',
                'phone' => '021-5000005',
                'email' => 'pic.mega@example.com',
            ],
        ];

        foreach ($leasings as $leasing) {
            Leasing::updateOrCreate(
                ['code' => $leasing['code']],
                $leasing + ['is_active' => true]
            );
        }
    }
}
