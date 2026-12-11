<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'public_id',
    'pending_registration_id',
    'user_id',
    'phone',
    'purpose',
    'otp_hash',
    'expires_at',
    'attempts',
    'max_attempts',
    'resend_available_at',
    'verified_at',
    'consumed_at',
])]
#[Hidden(['otp_hash'])]
class OtpChallenge extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'resend_available_at' => 'datetime',
            'verified_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
            'max_attempts' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OtpChallenge $challenge) {
            if (empty($challenge->public_id)) {
                $challenge->public_id = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pendingRegistration(): BelongsTo
    {
        return $this->belongsTo(PendingRegistration::class);
    }
}
