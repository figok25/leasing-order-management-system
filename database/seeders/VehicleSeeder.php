<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = [
            ['brand' => 'Honda', 'model' => 'Beat Street', 'year' => 2024, 'color' => 'Hitam', 'otr_price' => 19500000, 'selling_price' => 19900000, 'status' => 'available'],
            ['brand' => 'Honda', 'model' => 'Vario 160', 'year' => 2024, 'color' => 'Putih', 'otr_price' => 27500000, 'selling_price' => 28200000, 'status' => 'available'],
            ['brand' => 'Yamaha', 'model' => 'NMAX Turbo', 'year' => 2025, 'color' => 'Biru', 'otr_price' => 34500000, 'selling_price' => 35200000, 'status' => 'available'],
            ['brand' => 'Yamaha', 'model' => 'Aerox Alpha', 'year' => 2024, 'color' => 'Merah', 'otr_price' => 29800000, 'selling_price' => 30500000, 'status' => 'reserved'],
            ['brand' => 'Honda', 'model' => 'PCX 160', 'year' => 2024, 'color' => 'Silver', 'otr_price' => 33000000, 'selling_price' => 33800000, 'status' => 'available'],
            ['brand' => 'Suzuki', 'model' => 'Nex II', 'year' => 2023, 'color' => 'Hitam', 'otr_price' => 18700000, 'selling_price' => 19100000, 'status' => 'sold'],
            ['brand' => 'Honda', 'model' => 'Scoopy', 'year' => 2024, 'color' => 'Krem', 'otr_price' => 22000000, 'selling_price' => 22600000, 'status' => 'available'],
            ['brand' => 'Yamaha', 'model' => 'Fazzio', 'year' => 2024, 'color' => 'Hijau', 'otr_price' => 23500000, 'selling_price' => 24100000, 'status' => 'available'],
        ];

        foreach ($vehicles as $vehicle) {
            Vehicle::updateOrCreate(
                ['brand' => $vehicle['brand'], 'model' => $vehicle['model'], 'year' => $vehicle['year'], 'color' => $vehicle['color']],
                $vehicle
            );
        }
    }
}
