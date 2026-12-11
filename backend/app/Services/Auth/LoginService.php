<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Exceptions\Auth\OtpResendCooldownException;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoginService
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly OtpDeliveryService $otpDeliveryService,
    ) {
    }

    public function requestLoginOtp(string $phone): ?OtpChallenge
    {
        $user = User::query()
            ->where('phone', $phone)
            ->whereNotNull('phone_verified_at')
            ->first();

        if ($user === null) {
            return null;
        }

        $result = $this->otpService->createForUser($user);

        $this->otpDeliveryService->send(
            $result['challenge']->phone,
            $result['otp']
        );

        return $result['challenge'];
    }

    public function resendLoginOtp(string $publicId): OtpChallenge
    {
        $result = DB::transaction(function () use ($publicId): array {
            $currentChallenge = OtpChallenge::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            if (
                $currentChallenge === null ||
                $currentChallenge->purpose !== 'login' ||
                $currentChallenge->user_id === null ||
                $currentChallenge->verified_at !== null ||
                $currentChallenge->consumed_at !== null
            ) {
                throw ValidationException::withMessages([
                    'challenge_id' => 'Invalid or inactive login challenge.',
                ]);
            }

            $user = User::query()
                ->whereKey($currentChallenge->user_id)
                ->lockForUpdate()
                ->first();

            if ($user === null || $user->phone_verified_at === null) {
                throw ValidationException::withMessages([
                    'challenge_id' => 'Invalid or inactive login challenge.',
                ]);
            }

            $latestChallenge = $user->otpChallenges()
                ->where('purpose', 'login')
                ->latest('id')
                ->first();

            if (
                $latestChallenge === null ||
                $latestChallenge->getKey() !== $currentChallenge->getKey()
            ) {
                throw ValidationException::withMessages([
                    'challenge_id' => 'This login challenge is no longer active.',
                ]);
            }

            return $this->otpService->createForUser($user);
        });

        $this->otpDeliveryService->send(
            $result['challenge']->phone,
            $result['otp']
        );

        return $result['challenge'];
    }

    public function verifyLoginOtp(
        string $publicId,
        string $submittedOtp
    ): User {
        $result = DB::transaction(function () use (
            $publicId,
            $submittedOtp
        ): array {
            $challenge = OtpChallenge::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            if (
                $challenge === null ||
                $challenge->purpose !== 'login' ||
                $challenge->user_id === null ||
                $challenge->consumed_at !== null
            ) {
                return ['status' => 'invalid'];
            }

            $user = User::query()
                ->whereKey($challenge->user_id)
                ->lockForUpdate()
                ->first();

            if ($user === null || $user->phone_verified_at === null) {
                return ['status' => 'invalid'];
            }

            $verified = $this->otpService->verifyChallenge(
                $publicId,
                $submittedOtp,
                'login'
            );

            if (!$verified) {
                return ['status' => 'invalid'];
            }

            $challenge->forceFill([
                'consumed_at' => now(),
            ])->save();

            return [
                'status' => 'success',
                'user' => $user,
            ];
        });

        if ($result['status'] !== 'success') {
            throw ValidationException::withMessages([
                'otp' => 'Invalid, expired or already used OTP.',
            ]);
        }

        return $result['user'];
    }
}
