<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WaterMeter;
use App\Models\WaterMeterReading;
use App\Services\WaterMeterAnalyticsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class RealtimeMonitoringController extends Controller
{
    public function __construct(private readonly WaterMeterAnalyticsService $analytics) {}

    public function index(): View
    {
        $meters = WaterMeter::query()
            ->active()
            ->orderBy('code')
            ->get();

        $today = Carbon::today();
        $dailySummary = $this->analytics->buildDailySummary($today);
        $perMeterBreakdown = $this->analytics->buildPerMeterBreakdown($today);

        return view('admin.realtime', [
            'meters' => $meters,
            'initialFeed' => $this->generateTelemetrySnapshot($meters),
            'dailySummary' => $dailySummary,
            'perMeterBreakdown' => $perMeterBreakdown,
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $waterMeterId = $request->filled('water_meter_id')
            ? $request->integer('water_meter_id')
            : null;

        $meters = WaterMeter::query()
            ->active()
            ->when($waterMeterId !== null, fn ($q) => $q->whereKey($waterMeterId))
            ->orderBy('code')
            ->get();

        return response()->json($this->generateTelemetrySnapshot($meters));
    }

    /**
     * Generate simulated Tuya Smart Water Meter telemetry while physical hardware procurement is pending.
     *
     * @param  Collection<int, WaterMeter>  $meters
     * @return array{
     *     timestamp: string,
     *     time_label: string,
     *     mode: string,
     *     summary: array{
     *         total_flow_rate: float,
     *         total_water_m3: float,
     *         active_sensors: int,
     *         open_valves: int,
     *         avg_battery: int
     *     },
     *     meters: array<int, array{
     *         id: int,
     *         code: string,
     *         name: string,
     *         location: string,
     *         total_water: float,
     *         flow_rate: float,
     *         valve_state: string,
     *         battery_percentage: int,
     *         online: bool,
     *         last_ping: string
     *     }>
     * }
     */
    private function generateTelemetrySnapshot($meters): array
    {
        $now = Carbon::now();
        $meterRows = [];
        $totalFlow = 0.0;
        $totalWaterM3 = 0.0;
        $openValves = 0;
        $batterySum = 0;

        foreach ($meters as $index => $meter) {
            $phase = ($now->timestamp / 4) + ($index * 1.7);
            $baseFlow = 14.0 + ($index * 3.5);
            $flowRate = round(max(0.0, $baseFlow + (sin($phase) * 4.2) + (mt_rand(-80, 80) / 100)), 2);

            // Simulated Tuya total_water (stand meter in m3)
            $baseStand = 120.0 + ($index * 45.0);
            $increment = ($now->minute * 0.08) + ($flowRate * 0.002);
            $totalWater = round($baseStand + $increment, 3);

            $valveOpen = $flowRate > 0.5;
            if ($valveOpen) {
                $openValves++;
            }

            $battery = max(75, 98 - ($index * 4));
            $batterySum += $battery;
            $totalFlow += $flowRate;
            $totalWaterM3 += $totalWater;

            $meterRows[] = [
                'id' => $meter->id,
                'code' => $meter->code,
                'name' => $meter->name,
                'location' => $meter->location,
                'total_water' => $totalWater,
                'flow_rate' => $flowRate,
                'valve_state' => $valveOpen ? 'Terbuka' : 'Tertutup',
                'battery_percentage' => $battery,
                'online' => true,
                'last_ping' => $now->format('H:i:s'),
            ];
        }

        $count = count($meterRows);

        return [
            'timestamp' => $now->toIso8601String(),
            'time_label' => $now->format('H:i:s'),
            'mode' => 'tuya_simulation',
            'summary' => [
                'total_flow_rate' => round($totalFlow, 2),
                'total_water_m3' => round($totalWaterM3, 3),
                'active_sensors' => $count,
                'open_valves' => $openValves,
                'avg_battery' => $count > 0 ? (int) round($batterySum / $count) : 0,
            ],
            'meters' => $meterRows,
        ];
    }
}
