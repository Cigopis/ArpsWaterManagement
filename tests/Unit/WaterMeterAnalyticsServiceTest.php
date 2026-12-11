<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\WaterMeter;
use App\Models\WaterMeterReading;
use App\Services\WaterMeterAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WaterMeterAnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_summary_and_chart_data_compute_yesterday_today_and_accumulation_accurately(): void
    {
        $user = User::factory()->create();
        $meterA = WaterMeter::factory()->create(['code' => 'MTR-A']);
        $meterB = WaterMeter::factory()->create(['code' => 'MTR-B']);

        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();
        $twoDaysAgo = $today->copy()->subDays(2);

        // Two days ago: A=10, B=5 => 15
        WaterMeterReading::factory()->create(['water_meter_id' => $meterA->id, 'user_id' => $user->id, 'recorded_date' => $twoDaysAgo->toDateString(), 'meter_value' => 10.00]);
        WaterMeterReading::factory()->create(['water_meter_id' => $meterB->id, 'user_id' => $user->id, 'recorded_date' => $twoDaysAgo->toDateString(), 'meter_value' => 5.00]);

        // Yesterday: A=12, B=8 => 20
        WaterMeterReading::factory()->create(['water_meter_id' => $meterA->id, 'user_id' => $user->id, 'recorded_date' => $yesterday->toDateString(), 'meter_value' => 12.00]);
        WaterMeterReading::factory()->create(['water_meter_id' => $meterB->id, 'user_id' => $user->id, 'recorded_date' => $yesterday->toDateString(), 'meter_value' => 8.00]);

        // Today: A=14, B=11 => 25
        $todayReadingA = WaterMeterReading::factory()->create(['water_meter_id' => $meterA->id, 'user_id' => $user->id, 'recorded_date' => $today->toDateString(), 'meter_value' => 14.00]);
        $todayReadingB = WaterMeterReading::factory()->create(['water_meter_id' => $meterB->id, 'user_id' => $user->id, 'recorded_date' => $today->toDateString(), 'meter_value' => 11.00]);

        $service = new WaterMeterAnalyticsService;

        $summary = $service->buildDailySummary($today);
        $this->assertSame(20.0, $summary['yesterday_total']);
        $this->assertSame(25.0, $summary['today_total']);
        $this->assertSame(5.0, $summary['accumulated_yesterday_today']);
        $this->assertSame(5.0, $summary['difference']);
        $this->assertSame(60.0, $summary['overall_cumulative']);

        $enriched = $service->enrichReadingsWithAccumulation(collect([$todayReadingA, $todayReadingB]));
        $this->assertSame(12.0, $enriched[0]->getAttribute('yesterday_meter'));
        $this->assertSame(2.0, $enriched[0]->getAttribute('accumulated_yesterday_today'));
        $this->assertSame(36.0, $enriched[0]->getAttribute('cumulative_total'));

        $this->assertSame(8.0, $enriched[1]->getAttribute('yesterday_meter'));
        $this->assertSame(3.0, $enriched[1]->getAttribute('accumulated_yesterday_today'));
        $this->assertSame(24.0, $enriched[1]->getAttribute('cumulative_total'));

        $chartData = $service->buildChartData($today, 3);
        $this->assertCount(3, $chartData['labels']);
        $this->assertSame([0.0, 15.0, 20.0], $chartData['yesterday_series']);
        $this->assertSame([15.0, 20.0, 25.0], $chartData['today_series']);
        $this->assertSame([15.0, 5.0, 5.0], $chartData['accumulated_series']);

        $forecastInsufficient = $service->buildForecastData($today, 60, 7);
        $this->assertFalse($forecastInsufficient['is_eligible']);
        $this->assertSame(2, $forecastInsufficient['valid_days_count']);
        $this->assertSame(7, $forecastInsufficient['required_days']);

        // Seed 6 more prior days so there are >= 7 valid daily usage pairs
        for ($d = 3; $d <= 8; $d++) {
            WaterMeterReading::factory()->create([
                'water_meter_id' => $meterA->id,
                'user_id' => $user->id,
                'recorded_date' => $today->copy()->subDays($d)->toDateString(),
                'meter_value' => max(1.0, 10.0 - $d),
            ]);
        }

        $forecastEligible = $service->buildForecastData($today, 60, 7);
        $this->assertTrue($forecastEligible['is_eligible']);
        $this->assertGreaterThanOrEqual(7, $forecastEligible['valid_days_count']);
        $this->assertCount(7, $forecastEligible['forecast_rows']);
        $this->assertGreaterThanOrEqual(0.0, $forecastEligible['next_day_forecast']);
    }

    public function test_progressive_water_cost_and_monthly_billing_calculate_accurately(): void
    {
        $service = new WaterMeterAnalyticsService;

        // Default: 10 m3 @ 8800, 10 m3 @ 8800, >20 m3 @ 12500
        $cost5 = $service->calculateWaterCost(5.0);
        $this->assertSame(44000, $cost5['total_cost']);

        $cost15 = $service->calculateWaterCost(15.0);
        // (10 * 8800) + (5 * 8800) = 132000
        $this->assertSame(132000, $cost15['total_cost']);

        $cost25 = $service->calculateWaterCost(25.0);
        // (10 * 8800) + (10 * 8800) + (5 * 12500) = 88000 + 88000 + 62500 = 238500
        $this->assertSame(238500, $cost25['total_cost']);
        $this->assertSame(10.0, $cost25['tiers'][0]['usage_m3']);
        $this->assertSame(10.0, $cost25['tiers'][1]['usage_m3']);
        $this->assertSame(5.0, $cost25['tiers'][2]['usage_m3']);

        $user = User::factory()->create();
        $meter = WaterMeter::factory()->create(['code' => 'MTR-BILL']);

        $refDate = Carbon::create(2026, 12, 10);
        $prevMonthEnd = Carbon::create(2026, 11, 30);
        $dec9 = Carbon::create(2026, 12, 9);

        // Baseline at end of Nov = 100 m3
        WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => $prevMonthEnd->toDateString(),
            'meter_value' => 100.00,
        ]);
        // Dec 9 = 120 m3
        WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => $dec9->toDateString(),
            'meter_value' => 120.00,
        ]);
        // Dec 10 = 125 m3 -> daily usage = 5 m3 (44.000), monthly usage = 25 m3 (238.500)
        WaterMeterReading::factory()->create([
            'water_meter_id' => $meter->id,
            'user_id' => $user->id,
            'recorded_date' => $refDate->toDateString(),
            'meter_value' => 125.00,
        ]);

        $billing = $service->buildBillingSummary($refDate);
        $this->assertSame(5.0, $billing['daily']['usage_m3']);
        $this->assertSame(44000, $billing['daily']['total_cost']);
        $this->assertSame(25.0, $billing['monthly']['usage_m3']);
        $this->assertSame(238500, $billing['monthly']['total_cost']);
    }
}
