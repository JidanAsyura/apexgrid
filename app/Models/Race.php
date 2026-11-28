<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Race extends Model
{
    public const LOCKOUT_MINUTES_BEFORE_QUALI = 5;

    protected $fillable = [
        'season',
        'round',
        'race_name',
        'circuit_name',
        'country',
        'openf1_session_key',
        'fp1_starts_at',
        'quali_starts_at',
        'sprint_starts_at',
        'race_starts_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'season' => 'integer',
            'round' => 'integer',
            'openf1_session_key' => 'integer',
            'fp1_starts_at' => 'immutable_datetime',
            'quali_starts_at' => 'immutable_datetime',
            'sprint_starts_at' => 'immutable_datetime',
            'race_starts_at' => 'immutable_datetime',
        ];
    }

    public function results(): HasMany
    {
        return $this->hasMany(RaceResult::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }

    /**
     * FR-02.3: Waktu penguncian otomatis tepat 5 menit sebelum kualifikasi dimulai (UTC).
     */
    public function lockoutAt(): CarbonInterface
    {
        return $this->quali_starts_at->subMinutes(self::LOCKOUT_MINUTES_BEFORE_QUALI);
    }

    /**
     * FR-02.3: Cek apakah prediksi sudah terkunci.
     */
    public function isPredictionLocked(?CarbonInterface $now = null): bool
    {
        if ($this->status !== 'scheduled') {
            return true;
        }

        $referenceTime = $now ?? Carbon::now('UTC');

        return $referenceTime->greaterThanOrEqualTo($this->lockoutAt());
    }

    /**
     * FR-01.2: Konversi jadwal sesi ke zona waktu pengguna (default: Asia/Jakarta / WIB).
     */
    public function scheduleInTimezone(string $timezone = 'Asia/Jakarta'): array
    {
        return [
            'fp1' => $this->fp1_starts_at?->setTimezone($timezone),
            'sprint' => $this->sprint_starts_at?->setTimezone($timezone),
            'qualifying' => $this->quali_starts_at->setTimezone($timezone),
            'lockout' => $this->lockoutAt()->setTimezone($timezone),
            'race' => $this->race_starts_at->setTimezone($timezone),
        ];
    }
}
