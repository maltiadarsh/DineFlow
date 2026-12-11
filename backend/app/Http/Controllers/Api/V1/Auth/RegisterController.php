<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\Auth\OtpResendCooldownException;
use App\Http\Controllers\Controller;
use App\Services\Auth\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {
    }

    /**
     * Start customer registration and send OTP.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'username' => [
                'nullable',
                'string',
                'max:50',
                'alpha_dash',
                'unique:users,username',
            ],

            'phone' => [
                'required',
                'string',
                'regex:/^\+[1-9]\d{7,14}$/',
                'unique:users,phone',
            ],

            'registration_method' => [
                'required',
                'string',
                'in:otp,email_password',
            ],

            'email' => [
                'nullable',
                'required_if:registration_method,email_password',
                'string',
                'email:rfc',
                'max:255',
                'unique:users,email',
            ],

            'password' => [
                'nullable',
                'required_if:registration_method,email_password',
                'confirmed',
                Password::min(12)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ]);

        $challenge = $this->registrationService
            ->startRegistration($validated);

        return response()->json([
            'success' => true,
            'message' => 'OTP sent successfully.',
            'data' => [
                'challenge_id' => $challenge->public_id,
                'phone' => $challenge->phone,
                'expires_at' => $challenge->expires_at?->toISOString(),
                'resend_available_at' => $challenge->resend_available_at?->toISOString(),
            ],
        ], 202);
    }

    /**
     * Resend registration OTP.
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => [
                'required',
                'uuid',
            ],
        ]);

        try {
            $challenge = $this->registrationService
                ->resendRegistrationOtp($validated['challenge_id']);
        } catch (OtpResendCooldownException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'retry_after_seconds' => $exception->retryAfterSeconds,
            ], 429, [
                'Retry-After' => (string) $exception->retryAfterSeconds,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'A new OTP has been sent successfully.',
            'data' => [
                'challenge_id' => $challenge->public_id,
                'phone' => $challenge->phone,
                'expires_at' => $challenge->expires_at?->toISOString(),
                'resend_available_at' => $challenge->resend_available_at?->toISOString(),
            ],
        ], 202);
    }

    /**
     * Verify registration OTP, create account and authenticate customer.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => [
                'required',
                'uuid',
            ],

            'otp' => [
                'required',
                'string',
                'regex:/^\d{6}$/',
            ],
        ]);

        // Verify OTP and create customer account.
        $user = $this->registrationService->verifyRegistration(
            $validated['challenge_id'],
            $validated['otp'],
        );

        // Automatically authenticate the newly registered customer.
        Auth::guard('web')->login($user);

        // Regenerate session to prevent session fixation.
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Customer account created and authenticated successfully.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'phone_verified_at' => $user->phone_verified_at?->toISOString(),
                ],
            ],
        ], 201);
    }
}
