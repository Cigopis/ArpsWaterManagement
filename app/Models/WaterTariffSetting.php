<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tier1_limit',
    'tier1_rate',
    'tier2_limit',
    'tier2_rate',
    'tier3_rate',
    'updated_by',
])]
class WaterTariffSetting extends Model
{
    public const DEFAULT_TIER1_LIMIT = 10.0;

    public const DEFAULT_TIER1_RATE = 8800;

    public const DEFAULT_TIER2_LIMIT = 10.0;

    public const DEFAULT_TIER2_RATE = 8800;

    public const DEFAULT_TIER3_RATE = 12500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tier1_limit' => 'decimal:2',
            'tier1_rate' => 'integer',
            'tier2_limit' => 'decimal:2',
            'tier2_rate' => 'integer',
            'tier3_rate' => 'integer',
        ];
    }

    /**
     * @return array{
     *     tier1_limit: float,
     *     tier1_rate: int,
     *     tier2_limit: float,
     *     tier2_rate: int,
     *     tier3_rate: int
     * }
     */
    public static function defaults(): array
    {
        return [
            'tier1_limit' => self::DEFAULT_TIER1_LIMIT,
            'tier1_rate' => self::DEFAULT_TIER1_RATE,
            'tier2_limit' => self::DEFAULT_TIER2_LIMIT,
            'tier2_rate' => self::DEFAULT_TIER2_RATE,
            'tier3_rate' => self::DEFAULT_TIER3_RATE,
        ];
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
