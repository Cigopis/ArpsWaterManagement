<?php

namespace App\Services;

use App\Models\WaterMeter;
use App\Models\WaterMeterReading;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class WaterMeterAnalyticsService
{
    /**
     * Build daily summary KPIs comparing yesterday, today, and their accumulated final result.
     *
     * @return array{
     *     reference_date: Carbon,
     *     yesterday_date: Carbon,
     *     yesterday_total: float,
     *     today_total: float,
     *     accumulated_yesterday_today: float,
     *     difference: float,
     *     overall_cumulative: float,
     *     recorded_meters_today: int,
     *     total_active_meters: int
     * }
     */
    public function buildDailySummary(Carbon $referenceDate, ?int $waterMeterId = null, ?int $userId = null): array
    {
        $yesterdayDate = $referenceDate->copy()->subDay();

        $baseQuery = WaterMeterReading::query()
            ->when($waterMeterId !== null, fn ($q) => $q->where('water_meter_id', $waterMeterId))
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId));

        $yesterdayTotal = round((float) (clone $baseQuery)
            ->whereDate('recorded_date', $yesterdayDate->toDateString())
            ->sum('meter_value'), 2);

        $todayTotal = round((float) (clone $baseQuery)
            ->whereDate('recorded_date', $referenceDate->toDateString())
            ->sum('meter_value'), 2);

        $overallCumulative = round((float) (clone $baseQuery)
            ->whereDate('recorded_date', '<=', $referenceDate->toDateString())
            ->sum('meter_value'), 2);

        $recordedMetersToday = (int) (clone $baseQuery)
            ->whereDate('recorded_date', $referenceDate->toDateString())
            ->distinct('water_meter_id')
            ->count('water_meter_id');

        $totalActiveMeters = $waterMeterId !== null
            ? 1
            : WaterMeter::query()->active()->count();

        return [
            'reference_date' => $referenceDate->copy(),
            'yesterday_date' => $yesterdayDate,
            'yesterday_total' => $yesterdayTotal,
            'today_total' => $todayTotal,
            'accumulated_yesterday_today' => round($todayTotal - $yesterdayTotal, 2),
            'difference' => round($todayTotal - $yesterdayTotal, 2),
            'overall_cumulative' => $overallCumulative,
            'recorded_meters_today' => $recordedMetersToday,
            'total_active_meters' => $totalActiveMeters,
        ];
    }

    /**
     * Build per-meter breakdown for yesterday, today, and accumulated final result.
     *
     * @return Collection<int, array{
     *     meter: WaterMeter,
     *     yesterday_value: float,
     *     today_value: float,
     *     accumulated_yesterday_today: float,
     *     difference: float,
     *     cumulative_total: float,
     *     today_reading: ?WaterMeterReading
     * }>
     */
    public function buildPerMeterBreakdown(Carbon $referenceDate, ?int $waterMeterId = null): Collection
    {
        $yesterdayDate = $referenceDate->copy()->subDay();

        $meters = WaterMeter::query()
            ->active()
            ->when($waterMeterId !== null, fn ($q) => $q->whereKey($waterMeterId))
            ->orderBy('code')
            ->get();

        if ($meters->isEmpty()) {
            return collect();
        }

        $meterIds = $meters->pluck('id');

        $pairReadings = WaterMeterReading::query()
            ->with('user:id,name')
            ->whereIn('water_meter_id', $meterIds)
            ->where(function ($query) use ($yesterdayDate, $referenceDate): void {
                $query->whereDate('recorded_date', $yesterdayDate->toDateString())
                    ->orWhereDate('recorded_date', $referenceDate->toDateString());
            })
            ->get()
            ->groupBy('water_meter_id');

        $cumulativeSums = WaterMeterReading::query()
            ->selectRaw('water_meter_id, SUM(meter_value) as total_sum')
            ->whereIn('water_meter_id', $meterIds)
            ->whereDate('recorded_date', '<=', $referenceDate->toDateString())
            ->groupBy('water_meter_id')
            ->pluck('total_sum', 'water_meter_id');

        return $meters->map(function (WaterMeter $meter) use ($pairReadings, $cumulativeSums, $yesterdayDate, $referenceDate): array {
            $readingsForMeter = $pairReadings->get($meter->id, collect());

            $yesterdayReading = $readingsForMeter->first(
                fn (WaterMeterReading $reading): bool => $reading->recorded_date->toDateString() === $yesterdayDate->toDateString()
            );

            $todayReading = $readingsForMeter->first(
                fn (WaterMeterReading $reading): bool => $reading->recorded_date->toDateString() === $referenceDate->toDateString()
            );

            $yesterdayValue = round((float) ($yesterdayReading?->meter_value ?? 0.0), 2);
            $todayValue = round((float) ($todayReading?->meter_value ?? 0.0), 2);
            $cumulativeTotal = round((float) ($cumulativeSums->get($meter->id) ?? 0.0), 2);

            return [
                'meter' => $meter,
                'yesterday_value' => $yesterdayValue,
                'today_value' => $todayValue,
                'accumulated_yesterday_today' => round($todayValue - $yesterdayValue, 2),
                'difference' => round($todayValue - $yesterdayValue, 2),
                'cumulative_total' => $cumulativeTotal,
                'today_reading' => $todayReading,
            ];
        });
    }

    /**
     * Attach yesterday's meter, accumulated (yesterday + today), and cumulative total to each reading row without N+1 queries.
     *
     * @param  Collection<int, WaterMeterReading>  $readings
     * @return Collection<int, WaterMeterReading>
     */
    public function enrichReadingsWithAccumulation(Collection $readings): Collection
    {
        if ($readings->isEmpty()) {
            return $readings;
        }

        $meterIds = $readings->pluck('water_meter_id')->unique()->values();
        $maxDate = $readings->max(fn (WaterMeterReading $reading): string => $reading->recorded_date->toDateString());

        $historicalReadings = WaterMeterReading::query()
            ->select(['id', 'water_meter_id', 'recorded_date', 'meter_value'])
            ->whereIn('water_meter_id', $meterIds)
            ->whereDate('recorded_date', '<=', $maxDate)
            ->orderBy('recorded_date')
            ->get();

        $dailyMap = [];
        $cumulativeMap = [];

        foreach ($historicalReadings->groupBy('water_meter_id') as $meterId => $items) {
            $running = 0.0;
            foreach ($items as $item) {
                $dateKey = $item->recorded_date->toDateString();
                $val = (float) $item->meter_value;
                $running = round($running + $val, 2);

                $dailyMap[$meterId][$dateKey] = $val;
                $cumulativeMap[$meterId][$dateKey] = $running;
            }
        }

        return $readings->each(function (WaterMeterReading $reading) use ($dailyMap, $cumulativeMap): void {
            $dateKey = $reading->recorded_date->toDateString();
            $yesterdayKey = $reading->recorded_date->copy()->subDay()->toDateString();

            $yesterdayMeter = round((float) ($dailyMap[$reading->water_meter_id][$yesterdayKey] ?? 0.0), 2);
            $todayMeter = round((float) $reading->meter_value, 2);
            $accumulated = round($todayMeter - $yesterdayMeter, 2);
            $cumulativeTotal = round((float) ($cumulativeMap[$reading->water_meter_id][$dateKey] ?? $todayMeter), 2);

            $reading->setAttribute('yesterday_meter', $yesterdayMeter);
            $reading->setAttribute('accumulated_yesterday_today', $accumulated);
            $reading->setAttribute('cumulative_total', $cumulativeTotal);
        });
    }

    /**
     * Build Chart.js datasets for daily trends and per-meter accumulation comparison.
     *
     * @return array{
     *     labels: array<int, string>,
     *     dates: array<int, string>,
     *     yesterday_series: array<int, float>,
     *     today_series: array<int, float>,
     *     accumulated_series: array<int, float>,
     *     per_meter: array{
     *         labels: array<int, string>,
     *         yesterday_series: array<int, float>,
     *         today_series: array<int, float>,
     *         accumulated_series: array<int, float>
     *     }
     * }
     */
    public function buildChartData(Carbon $endDate, int $days = 14, ?int $waterMeterId = null, ?int $userId = null): array
    {
        $days = max(3, min($days, 60));
        $startDate = $endDate->copy()->subDays($days - 1);
        $queryStartDate = $startDate->copy()->subDay();

        $dailyTotals = WaterMeterReading::query()
            ->select(['recorded_date', 'meter_value'])
            ->when($waterMeterId !== null, fn ($q) => $q->where('water_meter_id', $waterMeterId))
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->whereDate('recorded_date', '>=', $queryStartDate->toDateString())
            ->whereDate('recorded_date', '<=', $endDate->toDateString())
            ->get()
            ->groupBy(fn (WaterMeterReading $row): string => $row->recorded_date->toDateString())
            ->map(fn (Collection $items): float => round((float) $items->sum('meter_value'), 2));

        $labels = [];
        $dates = [];
        $yesterdaySeries = [];
        $todaySeries = [];
        $accumulatedSeries = [];

        for ($i = 0; $i < $days; $i++) {
            $currentDate = $startDate->copy()->addDays($i);
            $dateKey = $currentDate->toDateString();
            $yesterdayKey = $currentDate->copy()->subDay()->toDateString();

            $yesterdayVal = round((float) ($dailyTotals->get($yesterdayKey) ?? 0.0), 2);
            $todayVal = round((float) ($dailyTotals->get($dateKey) ?? 0.0), 2);

            $labels[] = $currentDate->format('d M');
            $dates[] = $dateKey;
            $yesterdaySeries[] = $yesterdayVal;
            $todaySeries[] = $todayVal;
            $accumulatedSeries[] = round($todayVal - $yesterdayVal, 2);
        }

        $breakdown = $this->buildPerMeterBreakdown($endDate, $waterMeterId);

        return [
            'labels' => $labels,
            'dates' => $dates,
            'yesterday_series' => $yesterdaySeries,
            'today_series' => $todaySeries,
            'accumulated_series' => $accumulatedSeries,
            'per_meter' => [
                'labels' => $breakdown->map(fn (array $item): string => $item['meter']->code)->values()->all(),
                'yesterday_series' => $breakdown->pluck('yesterday_value')->values()->all(),
                'today_series' => $breakdown->pluck('today_value')->values()->all(),
                'accumulated_series' => $breakdown->pluck('accumulated_yesterday_today')->values()->all(),
            ],
        ];
    }

    /**
     * Build daily water usage forecast using damped linear trend + weighted moving average over up to 60 days of valid daily usage.
     *
     * @return array{
     *     is_eligible: bool,
     *     valid_days_count: int,
     *     required_days: int,
     *     average_daily_usage: float,
     *     next_day_forecast: float,
     *     weekly_forecast_total: float,
     *     trend_direction: string,
     *     trend_slope: float,
     *     labels: array<int, string>,
     *     actual_series: array<int, ?float>,
     *     forecast_series: array<int, ?float>,
     *     forecast_rows: array<int, array{date: string, label: string, predicted_usage: float}>
     * }
     */
    public function buildForecastData(
        Carbon $referenceDate,
        int $historyDays = 60,
        int $forecastDays = 7,
        ?int $waterMeterId = null,
    ): array {
        $requiredDays = 7;
        $historyDays = max(14, min($historyDays, 90));
        $startDate = $referenceDate->copy()->subDays($historyDays - 1);
        $queryStartDate = $startDate->copy()->subDay();

        $dailyTotals = WaterMeterReading::query()
            ->select(['recorded_date', 'meter_value'])
            ->when($waterMeterId !== null, fn ($q) => $q->where('water_meter_id', $waterMeterId))
            ->whereDate('recorded_date', '>=', $queryStartDate->toDateString())
            ->whereDate('recorded_date', '<=', $referenceDate->toDateString())
            ->get()
            ->groupBy(fn (WaterMeterReading $row): string => $row->recorded_date->toDateString())
            ->map(fn (Collection $items): float => round((float) $items->sum('meter_value'), 2));

        $validPoints = [];

        for ($i = 0; $i < $historyDays; $i++) {
            $currentDate = $startDate->copy()->addDays($i);
            $dateKey = $currentDate->toDateString();
            $yesterdayKey = $currentDate->copy()->subDay()->toDateString();

            if (! $dailyTotals->has($dateKey) || ! $dailyTotals->has($yesterdayKey)) {
                continue;
            }

            $usage = max(0.0, round((float) $dailyTotals->get($dateKey) - (float) $dailyTotals->get($yesterdayKey), 2));
            $validPoints[] = [
                'label' => $currentDate->format('d M'),
                'usage' => $usage,
            ];
        }

        $validCount = count($validPoints);

        if ($validCount < $requiredDays) {
            return [
                'is_eligible' => false,
                'valid_days_count' => $validCount,
                'required_days' => $requiredDays,
                'average_daily_usage' => 0.0,
                'next_day_forecast' => 0.0,
                'weekly_forecast_total' => 0.0,
                'trend_direction' => 'stabil',
                'trend_slope' => 0.0,
                'labels' => [],
                'actual_series' => [],
                'forecast_series' => [],
                'forecast_rows' => [],
            ];
        }

        // Display up to the last 14 valid days on the chart while using all valid points (up to 60 days) for calculation.
        $actualUsage = array_column($validPoints, 'usage');
        $averageDailyUsage = round(array_sum($actualUsage) / $validCount, 2);

        // Weighted Moving Average (recent days carry higher weight)
        $weightSum = 0.0;
        $weightedTotal = 0.0;
        foreach ($actualUsage as $idx => $val) {
            $weight = $idx + 1;
            $weightedTotal += $val * $weight;
            $weightSum += $weight;
        }
        $wmaLevel = $weightSum > 0 ? $weightedTotal / $weightSum : $averageDailyUsage;

        // Simple linear regression slope over all valid points
        $sumX = 0.0;
        $sumY = 0.0;
        $sumXY = 0.0;
        $sumXX = 0.0;

        foreach ($actualUsage as $x => $y) {
            $sumX += $x;
            $sumY += $y;
            $sumXY += ($x * $y);
            $sumXX += ($x * $x);
        }

        $denominator = ($validCount * $sumXX) - ($sumX * $sumX);
        $slope = $denominator != 0.0 ? (($validCount * $sumXY) - ($sumX * $sumY)) / $denominator : 0.0;
        $dampingFactor = 0.85;

        $trendDirection = match (true) {
            $slope > 0.15 => 'naik',
            $slope < -0.15 => 'turun',
            default => 'stabil',
        };

        $displayPoints = array_slice($validPoints, -14);
        $labels = array_column($displayPoints, 'label');
        $actualSeries = array_column($displayPoints, 'usage');
        $displayCount = count($displayPoints);

        $forecastSeries = array_fill(0, max(0, $displayCount - 1), null);
        if ($displayCount > 0) {
            $forecastSeries[] = $actualSeries[$displayCount - 1];
        }

        $forecastRows = [];
        $weeklyForecastTotal = 0.0;
        $dampedSum = 0.0;

        for ($step = 1; $step <= $forecastDays; $step++) {
            $futureDate = $referenceDate->copy()->addDays($step);
            $dampedSum += pow($dampingFactor, $step);
            $predicted = max(0.0, round($wmaLevel + ($slope * $dampedSum), 2));

            $labels[] = $futureDate->format('d M').' (Est)';
            $actualSeries[] = null;
            $forecastSeries[] = $predicted;

            $weeklyForecastTotal = round($weeklyForecastTotal + $predicted, 2);

            $forecastRows[] = [
                'date' => $futureDate->toDateString(),
                'label' => $futureDate->format('d M Y'),
                'predicted_usage' => $predicted,
            ];
        }

        return [
            'is_eligible' => true,
            'valid_days_count' => $validCount,
            'required_days' => $requiredDays,
            'average_daily_usage' => $averageDailyUsage,
            'next_day_forecast' => $forecastRows[0]['predicted_usage'] ?? 0.0,
            'weekly_forecast_total' => $weeklyForecastTotal,
            'trend_direction' => $trendDirection,
            'trend_slope' => round($slope, 2),
            'labels' => $labels,
            'actual_series' => $actualSeries,
            'forecast_series' => $forecastSeries,
            'forecast_rows' => $forecastRows,
        ];
    }
}
