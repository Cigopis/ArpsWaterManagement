<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWaterMeterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', Rule::unique('water_meters', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:255'],
            'initial_meter' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode meteran wajib diisi.',
            'code.unique' => 'Kode meteran sudah digunakan.',
            'name.required' => 'Nama titik meteran wajib diisi.',
            'location.required' => 'Lokasi meteran wajib diisi.',
        ];
    }
}
