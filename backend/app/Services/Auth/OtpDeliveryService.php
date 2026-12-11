<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Illuminate\Support\Facades\Log;
use RuntimeException;

class OtpDeliveryService
{
    /**
     * Send OTP to the customer's registered phone.
     *
     * Currently supports local/testing log delivery only.
     * A real SMS provider will be integrated later.
     */
    public function send(string $phone, string $otp): void
    {
        if (!preg_match('/\A\d{6}\z/', $otp)) {
            throw new RuntimeException(
                'Invalid OTP format for delivery.'
            );
        }

        if ($phone === '') {
            throw new RuntimeException(
                'A valid phone number is required for OTP delivery.'
            );
        }

        $driver = config('services.otp.delivery_driver', 'log');

        if (
            $driver === 'log' &&
            app()->environment(['local', 'testing'])
        ) {
            Log::info('DineFlow OTP delivery [LOCAL ONLY]', [
                'phone' => $phone,
                'otp' => $otp,
            ]);

            return;
        }

        throw new RuntimeException(
            'OTP delivery provider is not configured for this environment.'
        );
    }
}
