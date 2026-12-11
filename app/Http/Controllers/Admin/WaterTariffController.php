<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWaterTariffRequest;
use App\Models\WaterTariffSetting;
use Illuminate\Http\RedirectResponse;

class WaterTariffController extends Controller
{
    public function update(UpdateWaterTariffRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $setting = WaterTariffSetting::query()->first();

        $payload = [
            'tier1_limit' => $validated['tier1_limit'],
            'tier1_rate' => $validated['tier1_rate'],
            'tier2_limit' => $validated['tier2_limit'],
            'tier2_rate' => $validated['tier2_rate'],
            'tier3_rate' => $validated['tier3_rate'],
            'updated_by' => $request->user()->id,
        ];

        if ($setting !== null) {
            $setting->update($payload);
        } else {
            WaterTariffSetting::query()->create($payload);
        }

        return redirect()
            ->back()
            ->with('status', 'Pengaturan tarif biaya air berhasil diperbarui.');
    }
}
