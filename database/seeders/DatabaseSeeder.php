<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'Admin Utama',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Operator Logistik',
                'password' => Hash::make('password123'),
                'role' => 'operator',
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'dinda@customer.com'],
            [
                'name' => 'Dinda Customer',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );

        Carrier::firstOrCreate(['code' => 'KAC'], ['name' => 'Korean Air Cargo']);
        Carrier::firstOrCreate(['code' => 'GIA'], ['name' => 'Garuda Indonesia Cargo']);

        Location::firstOrCreate(
            ['name' => 'Incheon International Airport'],
            ['country_code' => 'KR', 'latitude' => 37.4602, 'longitude' => 126.4407]
        );

        Location::firstOrCreate(
            ['name' => 'Soekarno-Hatta International Airport'],
            ['country_code' => 'ID', 'latitude' => -6.1256, 'longitude' => 106.6558]
        );

        $this->call([
            LocationSeeder::class,
            ShipmentSeeder::class,
        ]);
    }
}
