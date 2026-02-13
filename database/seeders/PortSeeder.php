<?php

// database/seeders/PortSeeder.php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Port;

class PortSeeder extends Seeder
{
    public function run(): void
    {
        $ports = ['ميناء الإسكندرية', 'ميناء السويس', 'ميناء بورسعيد'];

        foreach ($ports as $port) {
            Port::firstOrCreate(['name' => $port]);
        }
    }
}