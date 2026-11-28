<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class League extends Model
{
    public const INVITE_CODE_LENGTH = 8; // Format: F1-XXXXX (8 karakter)

    protected $fillable = [
        'name',
        'invite_code',
        'owner_id',
        'season',
    ];

    protected function casts(): array
    {
        return [
            'season' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'league_user')
            ->withPivot(['total_points', 'joined_at'])
            ->orderByDesc('league_user.total_points');
    }

    /**
     * FR-03.1: Menghasilkan kode unik tepat 8 karakter (contoh: F1-9X2A8).
     */
    public static function generateUniqueInviteCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

        do {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'F1-'.$suffix; // Total: 3 + 5 = 8 karakter (Char 8)
        } while (self::query()->where('invite_code', $code)->exists());

        return $code;
    }
}
