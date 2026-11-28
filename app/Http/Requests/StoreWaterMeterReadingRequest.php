<?php

namespace App\Http\Requests;

use App\Models\WaterMeterReading;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreWaterMeterReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'water_meter_id' => [
                'required',
                'integer',
                Rule::exists('water_meters', 'id')->where('is_active', true),
            ],
            'recorded_date' => ['required', 'date', 'before_or_equal:today'],
            'meter_value' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['water_meter_id', 'recorded_date'])) {
                    return;
                }

                $date = Carbon::parse($this->string('recorded_date')->toString())->toDateString();

                $exists = WaterMeterReading::query()
                    ->where('water_meter_id', $this->integer('water_meter_id'))
                    ->whereDate('recorded_date', $date)
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('recorded_date', 'Data meteran untuk titik dan tanggal tersebut sudah tercatat.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'water_meter_id.required' => 'Titik meteran air wajib dipilih.',
            'water_meter_id.exists' => 'Titik meteran air tidak ditemukan atau sedang nonaktif.',
            'recorded_date.required' => 'Tanggal pencatatan wajib diisi.',
            'recorded_date.before_or_equal' => 'Tanggal pencatatan tidak boleh melebihi hari ini.',
            'meter_value.required' => 'Nilai meteran air wajib diisi.',
            'meter_value.numeric' => 'Nilai meteran air harus berupa angka.',
            'meter_value.min' => 'Nilai meteran air tidak boleh kurang dari 0.',
        ];
    }
}
