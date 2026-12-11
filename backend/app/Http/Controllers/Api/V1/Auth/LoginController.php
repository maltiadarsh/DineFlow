<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\Auth\OtpResendCooldownException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\LoginService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __construct(
        private readonly LoginService $loginService,
    ) {
    }

    public function requestOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => [
                'required',
                'string',
                'regex:/^\+[1-9]\d{7,14}$/',
            ],
        ]);

        try {
            $challenge = $this->loginService->requestLoginOtp(
                $validated['phone']
            );
        } catch (OtpResendCooldownException $exception) {
            return $this->cooldownResponse($exception);
        }

        return response()->json([
            'success' => true,
            'message' => 'If the account is eligible, an OTP will be sent.',
            'data' => [
                'challenge_id' => $challenge?->public_id,
                'expires_at' => $challenge?->expires_at?->toISOString(),
                'resend_available_at' =>
                    $challenge?->resend_available_at?->toISOString(),
            ],
        ], 202);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'uuid'],
        ]);

        try {
            $challenge = $this->loginService->resendLoginOtp(
                $validated['challenge_id']
            );
        } catch (OtpResendCooldownException $exception) {
            return $this->cooldownResponse($exception);
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP sent successfully.',
            'data' => [
                'challenge_id' => $challenge->public_id,
                'expires_at' => $challenge->expires_at?->toISOString(),
                'resend_available_at' =>
                    $challenge->resend_available_at?->toISOString(),
            ],
        ], 202);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'uuid'],
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $user = $this->loginService->verifyLoginOtp(
            $validated['challenge_id'],
            $validated['otp']
        );

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => $this->userResponse($user),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful.',
        ]);
    }

    private function cooldownResponse(
        OtpResendCooldownException $exception
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $exception->getMessage(),
            'retry_after_seconds' => $exception->retryAfterSeconds,
        ], 429)->header(
            'Retry-After',
            (string) $exception->retryAfterSeconds
        );
    }

    private function userResponse(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'phone_verified_at' => $user->phone_verified_at?->toISOString(),
        ];
    }
}
