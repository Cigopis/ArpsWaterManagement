<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWaterMeterRequest;
use App\Models\WaterMeter;
use Illuminate\Http\RedirectResponse;

class WaterMeterController extends Controller
{
    public function store(StoreWaterMeterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        WaterMeter::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'location' => $validated['location'],
            'initial_meter' => $validated['initial_meter'] ?? 0,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Titik meteran air baru berhasil ditambahkan.');
    }

    public function toggleActive(WaterMeter $waterMeter): RedirectResponse
    {
        $waterMeter->update([
            'is_active' => ! $waterMeter->is_active,
        ]);

        $statusLabel = $waterMeter->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.dashboard')
            ->with('status', "Titik meteran {$waterMeter->code} berhasil {$statusLabel}.");
    }
}
