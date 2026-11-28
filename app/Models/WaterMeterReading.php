<?php

namespace App\Models;

use Database\Factories\WaterMeterReadingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'water_meter_id',
    'user_id',
    'recorded_date',
    'meter_value',
    'notes',
    'verified_at',
    'verified_by',
])]
class WaterMeterReading extends Model
{
    /** @use HasFactory<WaterMeterReadingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recorded_date' => 'date',
            'meter_value' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function waterMeter(): BelongsTo
    {
        return $this->belongsTo(WaterMeter::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }
}
