<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaceResult extends Model
{
    protected $fillable = [
        'race_id',
        'driver_id',
        'grid_position',
        'finish_position',
        'position_text',
        'points',
        'has_fastest_lap',
        'is_dotd',
    ];

    protected function casts(): array
    {
        return [
            'grid_position' => 'integer',
            'finish_position' => 'integer',
            'points' => 'float',
            'has_fastest_lap' => 'boolean',
            'is_dotd' => 'boolean',
        ];
    }

    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Cek apakah pembalap berstatus DNF (Did Not Finish / Retired).
     */
    public function isDnf(): bool
    {
        return $this->finish_position === null || strtoupper($this->position_text) === 'R';
    }
}
