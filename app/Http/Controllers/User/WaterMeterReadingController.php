<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWaterMeterReadingRequest;
use App\Http\Requests\UpdateWaterMeterReadingRequest;
use App\Models\WaterMeterReading;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class WaterMeterReadingController extends Controller
{
    public function store(StoreWaterMeterReadingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        WaterMeterReading::create([
            'water_meter_id' => $validated['water_meter_id'],
            'user_id' => $request->user()->id,
            'recorded_date' => $validated['recorded_date'],
            'meter_value' => $validated['meter_value'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('user.dashboard')
            ->with('status', 'Catatan meteran air harian berhasil disimpan.');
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
            ->route('user.dashboard')
            ->with('status', 'Catatan meteran air berhasil diperbarui.');
    }

    public function destroy(WaterMeterReading $reading): RedirectResponse
    {
        Gate::authorize('delete', $reading);

        $reading->delete();

        return redirect()
            ->route('user.dashboard')
            ->with('status', 'Catatan meteran air berhasil dihapus.');
    }
}
