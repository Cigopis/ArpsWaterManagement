<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWaterMeterReadingRequest;
use App\Http\Requests\UpdateWaterMeterReadingRequest;
use App\Models\WaterMeterReading;
use App\Services\WaterMeterAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WaterMeterReadingController extends Controller
{
    public function __construct(
        private readonly WaterMeterAnalyticsService $analytics,
    ) {}

    public function store(StoreWaterMeterReadingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        WaterMeterReading::create([
            'water_meter_id' => $validated['water_meter_id'],
            'user_id' => $request->user()->id,
            'recorded_date' => $validated['recorded_date'],
            'meter_value' => $validated['meter_value'],
            'notes' => $validated['notes'] ?? null,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.dashboard', ['date' => $validated['recorded_date']])
            ->with('status', 'Data meter harian berhasil ditambahkan oleh Admin.');
    }

    public function update(UpdateWaterMeterReadingRequest $request, WaterMeterReading $reading): RedirectResponse
    {
        $reading->update($request->safe()->only([
            'water_meter_id',
            'recorded_date',
            'meter_value',
            'notes',
        ]));

        return redirect()
            ->back()
            ->with('status', 'Data meter harian berhasil diperbarui.');
    }

    public function verify(Request $request, WaterMeterReading $reading): RedirectResponse
    {
        if ($reading->isVerified()) {
            $reading->update([
                'verified_at' => null,
                'verified_by' => null,
            ]);
            $message = 'Status verifikasi data meteran dibatalkan.';
        } else {
            $reading->update([
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
            ]);
            $message = 'Data meteran harian berhasil diverifikasi.';
        }

        return redirect()->back()->with('status', $message);
    }

    public function destroy(WaterMeterReading $reading): RedirectResponse
    {
        $reading->delete();

        return redirect()
            ->back()
            ->with('status', 'Data meter harian berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $referenceDate = $request->filled('date')
            ? Carbon::parse($request->string('date')->toString())->startOfDay()
            : Carbon::today();

        $waterMeterId = $request->filled('water_meter_id')
            ? $request->integer('water_meter_id')
            : null;

        $readings = WaterMeterReading::query()
            ->with(['waterMeter:id,code,name', 'user:id,name'])
            ->when($waterMeterId !== null, fn ($q) => $q->where('water_meter_id', $waterMeterId))
            ->whereDate('recorded_date', '<=', $referenceDate->toDateString())
            ->orderByDesc('recorded_date')
            ->orderBy('water_meter_id')
            ->get();

        $this->analytics->enrichReadingsWithAccumulation($readings);

        $filename = 'laporan-meteran-air-'.$referenceDate->toDateString().'.csv';

        return response()->streamDownload(function () use ($readings): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Tanggal',
                'Kode Meter',
                'Nama Titik Meter',
                'Petugas',
                'Meter Hari Kemarin (m3)',
                'Meter Hari Ini (m3)',
                'Hasil Akhir Akumulasi Kemarin + Hari Ini (m3)',
                'Total Kumulatif (m3)',
                'Status Verifikasi',
                'Catatan',
            ]);

            foreach ($readings as $reading) {
                fputcsv($handle, [
                    $reading->recorded_date->toDateString(),
                    $reading->waterMeter->code,
                    $reading->waterMeter->name,
                    $reading->user->name,
                    number_format((float) $reading->getAttribute('yesterday_meter'), 2, '.', ''),
                    number_format((float) $reading->meter_value, 2, '.', ''),
                    number_format((float) $reading->getAttribute('accumulated_yesterday_today'), 2, '.', ''),
                    number_format((float) $reading->getAttribute('cumulative_total'), 2, '.', ''),
                    $reading->isVerified() ? 'Terverifikasi' : 'Menunggu Verifikasi',
                    $reading->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
