<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'phone',
    'registration_method',
    'provider',
    'provider_user_id',
    'provider_email',
    'expires_at',
])]
#[Hidden(['password'])]
class PendingRegistration extends Model
{
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'expires_at' => 'datetime',
        ];
    }

    public function otpChallenges(): HasMany
    {
        return $this->hasMany(OtpChallenge::class);
    }
}
