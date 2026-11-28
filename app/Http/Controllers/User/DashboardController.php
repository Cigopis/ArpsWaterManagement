<?php

namespace App\Http\Controllers\User;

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
        $user = $request->user();
        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();

        $meters = WaterMeter::query()
            ->active()
            ->orderBy('code')
            ->get();

        $todayReadingsByMeter = WaterMeterReading::query()
            ->with('user:id,name')
            ->whereDate('recorded_date', $today->toDateString())
            ->get()
            ->keyBy('water_meter_id');

        $yesterdayReadingsByMeter = WaterMeterReading::query()
            ->whereDate('recorded_date', $yesterday->toDateString())
            ->pluck('meter_value', 'water_meter_id')
            ->map(fn (mixed $val): float => round((float) $val, 2));

        $userSummary = $this->analytics->buildDailySummary($today, userId: $user->id);
        $userChart = $this->analytics->buildChartData($today, 14, userId: $user->id);

        $readings = WaterMeterReading::query()
            ->with(['waterMeter:id,code,name,location', 'verifier:id,name'])
            ->where('user_id', $user->id)
            ->orderByDesc('recorded_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $this->analytics->enrichReadingsWithAccumulation($readings->getCollection());

        return view('user.dashboard', [
            'meters' => $meters,
            'today' => $today,
            'yesterday' => $yesterday,
            'todayReadingsByMeter' => $todayReadingsByMeter,
            'yesterdayReadingsByMeter' => $yesterdayReadingsByMeter,
            'userSummary' => $userSummary,
            'userChart' => $userChart,
            'readings' => $readings,
        ]);
    }
}
