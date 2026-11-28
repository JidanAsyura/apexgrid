<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediction extends Model
{
    protected $fillable = [
        'user_id',
        'race_id',
        'p1_driver_id',
        'p2_driver_id',
        'p3_driver_id',
        'fl_driver_id',
        'dotd_driver_id',
        'predicted_dnf_count',
        'points_earned',
        'breakdown_json',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'predicted_dnf_count' => 'integer',
            'points_earned' => 'integer',
            'breakdown_json' => 'array',
            'calculated_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    public function p1Driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'p1_driver_id');
    }

    public function p2Driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'p2_driver_id');
    }

    public function p3Driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'p3_driver_id');
    }

    public function fastestLapDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'fl_driver_id');
    }

    public function dotdDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'dotd_driver_id');
    }
}
