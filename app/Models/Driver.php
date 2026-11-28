<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    protected $fillable = [
        'driver_ref',
        'code',
        'permanent_number',
        'full_name',
        'constructor_name',
        'constructor_color',
        'headshot_url',
        'career_poles',
        'career_podiums',
        'career_wins',
        'career_grand_slams',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'permanent_number' => 'integer',
            'career_poles' => 'integer',
            'career_podiums' => 'integer',
            'career_wins' => 'integer',
            'career_grand_slams' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function raceResults(): HasMany
    {
        return $this->hasMany(RaceResult::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('constructor_name')->orderBy('full_name');
    }
}
