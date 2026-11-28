<?php

namespace App\Models;

use Database\Factories\WaterMeterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'location', 'initial_meter', 'is_active'])]
class WaterMeter extends Model
{
    /** @use HasFactory<WaterMeterFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'initial_meter' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function readings(): HasMany
    {
        return $this->hasMany(WaterMeterReading::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
