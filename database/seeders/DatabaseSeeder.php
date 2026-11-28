<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@airmeter.test'],
            [
                'name' => 'Admin Pengelola',
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'user@airmeter.test'],
            [
                'name' => 'Budi Santoso',
                'role' => UserRole::User,
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'siti@airmeter.test'],
            [
                'name' => 'Siti Rahma',
                'role' => UserRole::User,
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );

        $this->call([
            WaterMeterSeeder::class,
            WaterMeterReadingSeeder::class,
        ]);
    }
}
