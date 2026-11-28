<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WaterMeter;
use App\Models\WaterMeterReading;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class WaterMeterReadingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $meters = WaterMeter::query()->orderBy('id')->get();
        $users = User::query()->where('role', UserRole::User)->get();
        $admin = User::query()->where('role', UserRole::Admin)->first();

        if ($meters->isEmpty() || $users->isEmpty()) {
            return;
        }

        $baseValues = [
            'MTR-001' => [21.40, 23.10, 22.80, 24.50, 26.20, 25.10, 23.90, 22.60, 24.80, 27.30, 25.90, 24.40, 26.80, 28.50],
            'MTR-002' => [14.20, 15.60, 14.90, 16.40, 17.80, 18.20, 16.50, 15.30, 16.90, 17.40, 18.90, 17.20, 18.60, 19.40],
            'MTR-003' => [11.80, 12.40, 13.10, 12.90, 14.20, 13.80, 12.50, 13.60, 14.50, 15.10, 14.80, 13.90, 15.20, 16.10],
            'MTR-004' => [7.50, 8.20, 7.90, 8.60, 9.10, 8.40, 7.80, 8.30, 8.90, 9.40, 8.70, 9.10, 9.60, null],
        ];

        $notesPool = [
            'Aliran air normal dan tekanan stabil.',
            'Pemeriksaan pagi selesai tanpa kendala.',
            'Pemakaian meningkat pada jam puncak.',
            'Kondisi meteran bersih dan terbaca jelas.',
            null,
        ];

        $today = Carbon::today();

        foreach ($meters as $meterIndex => $meter) {
            $values = $baseValues[$meter->code] ?? [];

            foreach ($values as $offset => $value) {
                if ($value === null) {
                    continue;
                }

                $daysAgo = count($values) - 1 - $offset;
                $date = $today->copy()->subDays($daysAgo);
                $reporter = $users[($meterIndex + $offset) % $users->count()];
                $isPastDay = $daysAgo > 0;

                WaterMeterReading::query()->updateOrCreate(
                    [
                        'water_meter_id' => $meter->id,
                        'recorded_date' => $date->toDateString(),
                    ],
                    [
                        'user_id' => $reporter->id,
                        'meter_value' => $value,
                        'notes' => $notesPool[($meterIndex + $offset) % count($notesPool)],
                        'verified_at' => $isPastDay && $admin ? $date->copy()->setTime(17, 30) : null,
                        'verified_by' => $isPastDay && $admin ? $admin->id : null,
                    ],
                );
            }
        }
    }
}
