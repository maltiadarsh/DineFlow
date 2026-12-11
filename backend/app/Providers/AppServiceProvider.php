<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Registration: Start
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('auth-register-start', function (Request $request) {
            $phone = hash(
                'sha256',
                (string) $request->input('phone', '')
            );

            return [
                Limit::perMinute(10)
                    ->by('register-start-ip:' . $request->ip()),

                Limit::perMinute(3)
                    ->by('register-start-phone:' . $phone),
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | Registration: Resend OTP
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('auth-register-resend', function (Request $request) {
            $challengeId = hash(
                'sha256',
                (string) $request->input('challenge_id', '')
            );

            return [
                Limit::perMinute(10)
                    ->by('register-resend-ip:' . $request->ip()),

                Limit::perMinute(3)
                    ->by('register-resend-challenge:' . $challengeId),
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | Registration: Verify OTP
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('auth-register-verify', function (Request $request) {
            $challengeId = hash(
                'sha256',
                (string) $request->input('challenge_id', '')
            );

            return [
                Limit::perMinute(30)
                    ->by('register-verify-ip:' . $request->ip()),

                Limit::perMinute(10)
                    ->by('register-verify-challenge:' . $challengeId),
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | Login: Request OTP
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('auth-login-request', function (Request $request) {
            $phone = hash(
                'sha256',
                (string) $request->input('phone', '')
            );

            return [
                Limit::perMinute(10)
                    ->by('login-request-ip:' . $request->ip()),

                Limit::perMinute(3)
                    ->by('login-request-phone:' . $phone),
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | Login: Resend OTP
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('auth-login-resend', function (Request $request) {
            $challengeId = hash(
                'sha256',
                (string) $request->input('challenge_id', '')
            );

            return [
                Limit::perMinute(10)
                    ->by('login-resend-ip:' . $request->ip()),

                Limit::perMinute(3)
                    ->by('login-resend-challenge:' . $challengeId),
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | Login: Verify OTP
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('auth-login-verify', function (Request $request) {
            $challengeId = hash(
                'sha256',
                (string) $request->input('challenge_id', '')
            );

            return [
                Limit::perMinute(30)
                    ->by('login-verify-ip:' . $request->ip()),

                Limit::perMinute(10)
                    ->by('login-verify-challenge:' . $challengeId),
            ];
        });
    }
}
