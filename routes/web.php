<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\RealtimeMonitoringController as AdminRealtimeMonitoringController;
use App\Http\Controllers\Admin\WaterMeterController as AdminWaterMeterController;
use App\Http\Controllers\Admin\WaterMeterReadingController as AdminWaterMeterReadingController;
use App\Http\Controllers\Admin\WaterTariffController as AdminWaterTariffController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\WaterMeterReadingController as UserWaterMeterReadingController;
use App\Models\WaterMeter;
use App\Services\WaterMeterAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

Route::get('/', function (WaterMeterAnalyticsService $analytics) {
    $today = Carbon::today();

    return view('welcome', [
        'summary' => $analytics->buildDailySummary($today),
        'activeMetersCount' => WaterMeter::query()->active()->count(),
    ]);
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function (Request $request): RedirectResponse {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('user.dashboard');
    })->name('dashboard');

    Route::prefix('user')->name('user.')->group(function (): void {
        Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('dashboard');
        Route::post('/readings', [UserWaterMeterReadingController::class, 'store'])->name('readings.store');
        Route::put('/readings/{reading}', [UserWaterMeterReadingController::class, 'update'])->name('readings.update');
        Route::delete('/readings/{reading}', [UserWaterMeterReadingController::class, 'destroy'])->name('readings.destroy');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/realtime', [AdminRealtimeMonitoringController::class, 'index'])->name('realtime');
        Route::get('/realtime/feed', [AdminRealtimeMonitoringController::class, 'feed'])->name('realtime.feed');
        Route::get('/readings/export', [AdminWaterMeterReadingController::class, 'export'])->name('readings.export');
        Route::post('/readings', [AdminWaterMeterReadingController::class, 'store'])->name('readings.store');
        Route::put('/readings/{reading}', [AdminWaterMeterReadingController::class, 'update'])->name('readings.update');
        Route::patch('/readings/{reading}/verify', [AdminWaterMeterReadingController::class, 'verify'])->name('readings.verify');
        Route::delete('/readings/{reading}', [AdminWaterMeterReadingController::class, 'destroy'])->name('readings.destroy');

        Route::post('/meters', [AdminWaterMeterController::class, 'store'])->name('meters.store');
        Route::patch('/meters/{waterMeter}/toggle', [AdminWaterMeterController::class, 'toggleActive'])->name('meters.toggle');
        Route::patch('/tariff', [AdminWaterTariffController::class, 'update'])->name('tariff.update');
    });
});
