<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@loms.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '081200000001',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'supervisor@loms.test'],
            [
                'name' => 'Supervisor Dealer',
                'password' => Hash::make('password'),
                'role' => 'supervisor',
                'phone' => '081200000002',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'sales@loms.test'],
            [
                'name' => 'Sales Dealer',
                'password' => Hash::make('password'),
                'role' => 'sales',
                'phone' => '081200000003',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
