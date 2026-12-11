<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WaterMeter;
use App\Models\WaterMeterReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WaterMeterPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_home_login_and_register_pages(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_registered_user_always_receives_user_role_and_redirects_to_user_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Petugas Baru',
            'email' => 'petugas@airmeter.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('user.dashboard'));

        $user = User::query()->where('email', 'petugas@airmeter.test')->firstOrFail();
        $this->assertSame(UserRole::User, $user->role);
        $this->assertFalse($user->isAdmin());
    }

    public function test_login_redirects_based_on_user_role(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $admin = User::factory()->admin()->create(['password' => 'secret123']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertRedirect(route('user.dashboard'));

        $this->post('/logout')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_non_admin_user_cannot_access_admin_endpoints(): void
    {
        $user = User::factory()->create();
        $meter = WaterMeter::factory()->create();
        $reading = WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.readings.export'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.meters.store'), [
            'code' => 'MTR-999',
            'name' => 'Meter Baru',
            'location' => 'Blok Z',
        ])->assertForbidden();
        $this->actingAs($user)->patch(route('admin.readings.verify', $reading))->assertForbidden();
    }

    public function test_user_can_create_update_and_delete_own_unverified_reading_and_cannot_duplicate_same_date(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $meter = WaterMeter::factory()->create();
        $today = Carbon::today()->toDateString();

        $this->actingAs($user)->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('userMeterChart');

        $this->actingAs($user)->post(route('user.readings.store'), [
            'water_meter_id' => $meter->id,
            'recorded_date' => $today,
            'meter_value' => '18.75',
            'notes' => 'Pencatatan pagi',
        ])->assertRedirect(route('user.dashboard'));

        $reading = WaterMeterReading::query()->firstOrFail();
        $this->assertSame('18.75', number_format((float) $reading->meter_value, 2, '.', ''));

        // Duplicate same meter + same date must fail validation
        $this->actingAs($user)->post(route('user.readings.store'), [
            'water_meter_id' => $meter->id,
            'recorded_date' => $today,
            'meter_value' => '20.00',
        ])->assertSessionHasErrors(['recorded_date']);

        // Other user cannot edit or delete it
        $this->actingAs($otherUser)->put(route('user.readings.update', $reading), [
            'water_meter_id' => $meter->id,
            'recorded_date' => $today,
            'meter_value' => '22.00',
        ])->assertForbidden();

        // Owner can update unverified reading
        $this->actingAs($user)->put(route('user.readings.update', $reading), [
            'water_meter_id' => $meter->id,
            'recorded_date' => $today,
            'meter_value' => '19.50',
            'notes' => 'Revisi angka',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertSame('19.50', number_format((float) $reading->fresh()->meter_value, 2, '.', ''));

        // Owner can delete unverified reading
        $this->actingAs($user)->delete(route('user.readings.destroy', $reading))
            ->assertRedirect(route('user.dashboard'));

        $this->assertDatabaseMissing('water_meter_readings', ['id' => $reading->id]);
    }

    public function test_user_cannot_modify_verified_reading(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $meter = WaterMeter::factory()->create();
        $reading = WaterMeterReading::factory()->verified($admin)->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => Carbon::today()->toDateString(),
            'meter_value' => 15.00,
        ]);

        $this->actingAs($user)->put(route('user.readings.update', $reading), [
            'water_meter_id' => $meter->id,
            'recorded_date' => Carbon::today()->toDateString(),
            'meter_value' => 99.00,
        ])->assertForbidden();

        $this->actingAs($user)->delete(route('user.readings.destroy', $reading))->assertForbidden();
    }

    public function test_admin_dashboard_displays_daily_data_yesterday_today_accumulation_and_charts(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $meter = WaterMeter::factory()->create([
            'code' => 'MTR-010',
            'name' => 'Gedung Sentral',
        ]);

        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();

        WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => $yesterday->toDateString(),
            'meter_value' => 12.40,
        ]);

        WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => $today->toDateString(),
            'meter_value' => 15.60,
        ]);

        // 15.60 - 12.40 = 3.20
        $response = $this->actingAs($admin)->get(route('admin.dashboard', [
            'date' => $today->toDateString(),
            'range' => 7,
        ]));

        $response->assertOk()
            ->assertSee('Monitoring Data Meter Air Harian')
            ->assertSee('12,40')
            ->assertSee('15,60')
            ->assertSee('3,20')
            ->assertSee('adminAccumulationChart')
            ->assertSee('adminPerMeterChart')
            ->assertSee('Data Belum Memenuhi Persyaratan Peramalan');
    }

    public function test_admin_can_verify_readings_manage_meters_and_export_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $meter = WaterMeter::factory()->create(['code' => 'MTR-020']);

        $reading = WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => Carbon::today()->toDateString(),
            'meter_value' => 11.25,
        ]);

        $this->actingAs($admin)->patch(route('admin.readings.verify', $reading))
            ->assertRedirect();
        $this->assertNotNull($reading->fresh()->verified_at);

        $this->actingAs($admin)->post(route('admin.meters.store'), [
            'code' => 'mtr-021',
            'name' => 'Meteran Gudang',
            'location' => 'Gudang Belakang',
        ])->assertRedirect(route('admin.dashboard'));

        $createdMeter = WaterMeter::query()->where('code', 'MTR-021')->firstOrFail();
        $this->assertTrue($createdMeter->is_active);

        $this->actingAs($admin)->patch(route('admin.meters.toggle', $createdMeter))
            ->assertRedirect(route('admin.dashboard'));
        $this->assertFalse($createdMeter->fresh()->is_active);

        $exportResponse = $this->actingAs($admin)->get(route('admin.readings.export'));
        $exportResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('Content-Type'));
    }

    public function test_admin_can_view_realtime_monitoring_and_fetch_telemetry_feed(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        WaterMeter::factory()->create(['code' => 'MTR-RT1', 'name' => 'Pompa Utama']);

        $this->actingAs($user)->get(route('admin.realtime'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.realtime.feed'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.realtime'))
            ->assertOk()
            ->assertSee('Dashboard Monitoring Air Realtime')
            ->assertSee('Pemakaian Air Harian (Pencatatan Manual)')
            ->assertSee('Pemakaian Harian per Titik Meteran')
            ->assertSee('realtimeFlowChart');

        $this->actingAs($admin)->getJson(route('admin.realtime.feed'))
            ->assertOk()
            ->assertJsonStructure([
                'timestamp',
                'time_label',
                'mode',
                'summary' => ['total_flow_rate', 'total_water_m3', 'active_sensors', 'open_valves', 'avg_battery'],
                'meters' => [
                    ['id', 'code', 'name', 'location', 'total_water', 'flow_rate', 'valve_state', 'battery_percentage', 'online', 'last_ping'],
                ],
            ]);
    }

    public function test_admin_can_view_water_costs_and_update_progressive_tariff_while_user_cannot(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $meter = WaterMeter::factory()->create(['code' => 'MTR-COST']);

        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();

        WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => $yesterday->toDateString(),
            'meter_value' => 10.00,
        ]);

        WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => $today->toDateString(),
            'meter_value' => 15.00,
        ]);

        // Daily usage = 5 m3 => 5 * 8800 = Rp 44.000
        $this->actingAs($admin)->get(route('admin.dashboard', ['date' => $today->toDateString()]))
            ->assertOk()
            ->assertSee('Biaya Pemakaian Air Harian')
            ->assertSee('Biaya Pemakaian Air Bulanan')
            ->assertSee('Rp 44.000');

        // Non-admin cannot update tariff
        $this->actingAs($user)->patch(route('admin.tariff.update'), [
            'tier1_limit' => 10,
            'tier1_rate' => 9000,
            'tier2_limit' => 10,
            'tier2_rate' => 10000,
            'tier3_rate' => 15000,
        ])->assertForbidden();

        // Admin updates tariff
        $this->actingAs($admin)->patch(route('admin.tariff.update'), [
            'tier1_limit' => 10,
            'tier1_rate' => 9000,
            'tier2_limit' => 10,
            'tier2_rate' => 10000,
            'tier3_rate' => 15000,
        ])->assertRedirect();

        $this->assertDatabaseHas('water_tariff_settings', [
            'tier1_rate' => 9000,
            'tier2_rate' => 10000,
            'tier3_rate' => 15000,
            'updated_by' => $admin->id,
        ]);

        // Daily usage = 5 m3 * 9000 = Rp 45.000
        $this->actingAs($admin)->get(route('admin.dashboard', ['date' => $today->toDateString()]))
            ->assertOk()
            ->assertSee('Rp 45.000');
    }
}
