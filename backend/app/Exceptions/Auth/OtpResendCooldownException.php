<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use RuntimeException;

class OtpResendCooldownException extends RuntimeException
{
    public function __construct(
        public readonly int $retryAfterSeconds
    ) {
        parent::__construct(
            'Please wait before requesting another OTP.'
        );
    }
}
