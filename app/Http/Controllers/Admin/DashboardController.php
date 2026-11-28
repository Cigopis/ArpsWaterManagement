<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WaterMeter;
use App\Models\WaterMeterReading;
use App\Services\WaterMeterAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly WaterMeterAnalyticsService $analytics,
    ) {}

    public function index(Request $request): View
    {
        $referenceDate = $request->filled('date')
            ? Carbon::parse($request->string('date')->toString())->startOfDay()
            : Carbon::today();

        $waterMeterId = $request->filled('water_meter_id')
            ? $request->integer('water_meter_id')
            : null;

        $rangeDays = in_array($request->integer('range'), [7, 14, 30], true)
            ? $request->integer('range')
            : 7;

        $meters = WaterMeter::query()
            ->orderBy('code')
            ->get();

        $summary = $this->analytics->buildDailySummary($referenceDate, $waterMeterId);
        $perMeterBreakdown = $this->analytics->buildPerMeterBreakdown($referenceDate, $waterMeterId);
        $chartData = $this->analytics->buildChartData($referenceDate, $rangeDays, $waterMeterId);
        $forecastData = $this->analytics->buildForecastData($referenceDate, 60, 7, $waterMeterId);

        $readings = WaterMeterReading::query()
            ->with(['waterMeter:id,code,name,location', 'user:id,name,email', 'verifier:id,name'])
            ->when($waterMeterId !== null, fn ($q) => $q->where('water_meter_id', $waterMeterId))
            ->whereDate('recorded_date', '<=', $referenceDate->toDateString())
            ->orderByDesc('recorded_date')
            ->orderBy('water_meter_id')
            ->paginate(12)
            ->withQueryString();

        $this->analytics->enrichReadingsWithAccumulation($readings->getCollection());

        return view('admin.dashboard', [
            'referenceDate' => $referenceDate,
            'selectedMeterId' => $waterMeterId,
            'rangeDays' => $rangeDays,
            'meters' => $meters,
            'summary' => $summary,
            'perMeterBreakdown' => $perMeterBreakdown,
            'chartData' => $chartData,
            'forecastData' => $forecastData,
            'readings' => $readings,
        ]);
    }
}
