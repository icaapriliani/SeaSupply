<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\Category;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users
        $owner = User::firstOrCreate(
            ['email' => 'hasan@seasupply.com'],
            [
                'name'     => 'Pak Hasan',
                'phone'    => '0813-9876-5432',
                'password' => Hash::make('12345'),
            ]
        );

        $employee = User::firstOrCreate(
            ['email' => 'rian@seasupply.com'],
            [
                'name'     => 'Rian Hidayat',
                'phone'    => '0815-1234-5678',
                'password' => Hash::make('12345'),
            ]
        );

        $buyer = User::firstOrCreate(
            ['email' => 'budi@seasupply.com'],
            [
                'name'     => 'Budi Santoso',
                'phone'    => '0812-3456-7890',
                'password' => Hash::make('12345'),
            ]
        );

        // Panggil SimulationSeeder agar hanya data 3 UMKM Pademawu sesuai Excel (data new.xlsx) yang aktif
        $this->call(SimulationSeeder::class);
    }
}
