<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'nik' => '3573010101900001',
                'name' => 'Ahmad Fauzi',
                'birth_place' => 'Malang',
                'birth_date' => '1990-01-01',
                'gender' => 'male',
                'phone' => '081234500001',
                'email' => 'ahmad.fauzi@example.com',
                'address' => 'Jl. Sukarno Hatta No. 10, Malang',
                'marital_status' => 'married',
                'occupation' => 'Karyawan Swasta',
                'company_name' => 'PT Sumber Makmur',
                'income' => 6500000,
                'company_address' => 'Jl. Industri No. 5, Malang',
            ],
            [
                'nik' => '3573020202920002',
                'name' => 'Siti Rahma',
                'birth_place' => 'Surabaya',
                'birth_date' => '1992-02-02',
                'gender' => 'female',
                'phone' => '081234500002',
                'email' => 'siti.rahma@example.com',
                'address' => 'Jl. Ijen No. 20, Malang',
                'marital_status' => 'single',
                'occupation' => 'Wiraswasta',
                'company_name' => 'Toko Rahma Jaya',
                'income' => 8000000,
                'company_address' => 'Pasar Besar Blok C No. 3, Malang',
            ],
            [
                'nik' => '3573030303880003',
                'name' => 'Budi Prasetyo',
                'birth_place' => 'Blitar',
                'birth_date' => '1988-03-03',
                'gender' => 'male',
                'phone' => '081234500003',
                'email' => null,
                'address' => 'Jl. Kawi No. 15, Malang',
                'marital_status' => 'married',
                'occupation' => 'PNS',
                'company_name' => 'Pemkot Malang',
                'income' => 7200000,
                'company_address' => 'Jl. Tugu No. 1, Malang',
            ],
            [
                'nik' => '3573040404950004',
                'name' => 'Dewi Anggraini',
                'birth_place' => 'Kediri',
                'birth_date' => '1995-04-04',
                'gender' => 'female',
                'phone' => '081234500004',
                'email' => 'dewi.a@example.com',
                'address' => 'Jl. Soekarno Hatta No. 88, Malang',
                'marital_status' => 'single',
                'occupation' => 'Karyawan Swasta',
                'company_name' => 'PT Anugerah Sejahtera',
                'income' => 5500000,
                'company_address' => 'Jl. Raya Langsep No. 7, Malang',
            ],
            [
                'nik' => '3573050505850005',
                'name' => 'Hendra Gunawan',
                'birth_place' => 'Malang',
                'birth_date' => '1985-05-05',
                'gender' => 'male',
                'phone' => '081234500005',
                'email' => 'hendra.g@example.com',
                'address' => 'Jl. Veteran No. 33, Malang',
                'marital_status' => 'married',
                'occupation' => 'Wiraswasta',
                'company_name' => 'Bengkel Gunawan Motor',
                'income' => 9500000,
                'company_address' => 'Jl. Veteran No. 33, Malang',
            ],
        ];

        foreach ($customers as $customer) {
            $existing = Customer::withTrashed()->where('nik', $customer['nik'])->first();

            if ($existing) {
                $existing->update($customer);

                continue;
            }

            Customer::create($customer + ['customer_number' => Customer::generateCustomerNumber()]);
        }
    }
}
