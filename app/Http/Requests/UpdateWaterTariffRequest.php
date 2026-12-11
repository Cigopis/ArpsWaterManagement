<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWaterTariffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'tier1_limit' => ['required', 'numeric', 'min:1', 'max:10000'],
            'tier1_rate' => ['required', 'integer', 'min:0', 'max:10000000'],
            'tier2_limit' => ['required', 'numeric', 'min:1', 'max:10000'],
            'tier2_rate' => ['required', 'integer', 'min:0', 'max:10000000'],
            'tier3_rate' => ['required', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tier1_limit.required' => 'Batas volume Blok 1 wajib diisi.',
            'tier1_limit.min' => 'Batas volume Blok 1 minimal 1 m³.',
            'tier1_rate.required' => 'Harga tarif Blok 1 wajib diisi.',
            'tier2_limit.required' => 'Batas volume Blok 2 wajib diisi.',
            'tier2_limit.min' => 'Batas volume Blok 2 minimal 1 m³.',
            'tier2_rate.required' => 'Harga tarif Blok 2 wajib diisi.',
            'tier3_rate.required' => 'Harga tarif Blok 3 wajib diisi.',
        ];
    }
}
