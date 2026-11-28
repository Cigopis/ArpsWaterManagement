<?php

namespace Database\Seeders;

use App\Models\WaterMeter;
use Illuminate\Database\Seeder;

class WaterMeterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $meters = [
            [
                'code' => 'MTR-001',
                'name' => 'Gedung Utama',
                'location' => 'Lantai Dasar - Ruang Pompa',
                'initial_meter' => 0,
                'is_active' => true,
            ],
            [
                'code' => 'MTR-002',
                'name' => 'Blok A Hunian',
                'location' => 'Area Timur - Blok A',
                'initial_meter' => 0,
                'is_active' => true,
            ],
            [
                'code' => 'MTR-003',
                'name' => 'Blok B Hunian',
                'location' => 'Area Barat - Blok B',
                'initial_meter' => 0,
                'is_active' => true,
            ],
            [
                'code' => 'MTR-004',
                'name' => 'Area Taman & Kolam',
                'location' => 'Taman Tengah',
                'initial_meter' => 0,
                'is_active' => true,
            ],
        ];

        foreach ($meters as $meter) {
            WaterMeter::query()->updateOrCreate(
                ['code' => $meter['code']],
                $meter,
            );
        }
    }
}
