<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\OtpChallenge;
use App\Models\PendingRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly OtpDeliveryService $otpDeliveryService,
    ) {
    }

    /**
     * Start customer registration and send OTP.
     */
    public function startRegistration(array $data): OtpChallenge
    {
        $result = DB::transaction(function () use ($data): array {
            $pendingRegistration = PendingRegistration::create([
                'name' => $data['name'],
                'username' => $data['username'] ?? null,
                'email' => $data['email'] ?? null,
                'password' => $data['password'] ?? null,
                'phone' => $data['phone'],
                'registration_method' => $data['registration_method'],
                'expires_at' => now()->addMinutes(15),
            ]);

            return $this->otpService
                ->createForPendingRegistration($pendingRegistration);
        });

        // Deliver OTP only after the database transaction commits.
        $this->otpDeliveryService->send(
            $result['challenge']->phone,
            $result['otp']
        );

        return $result['challenge'];
    }

    /**
     * Resend OTP for an existing pending registration.
     */
    public function resendRegistrationOtp(string $publicId): OtpChallenge
    {
        $result = DB::transaction(function () use ($publicId): array {
            $currentChallenge = OtpChallenge::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            if (
                $currentChallenge === null ||
                $currentChallenge->purpose !== 'registration' ||
                $currentChallenge->pending_registration_id === null ||
                $currentChallenge->consumed_at !== null ||
                $currentChallenge->verified_at !== null
            ) {
                throw ValidationException::withMessages([
                    'challenge_id' => 'Invalid or inactive registration challenge.',
                ]);
            }

            $pendingRegistration = PendingRegistration::query()
                ->whereKey($currentChallenge->pending_registration_id)
                ->lockForUpdate()
                ->first();

            if (
                $pendingRegistration === null ||
                $pendingRegistration->expires_at === null ||
                $pendingRegistration->expires_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'registration' => 'Registration session has expired.',
                ]);
            }

            // Only the latest registration challenge can be used for resend.
            $latestChallenge = $pendingRegistration->otpChallenges()
                ->where('purpose', 'registration')
                ->latest('id')
                ->first();

            if (
                $latestChallenge === null ||
                $latestChallenge->getKey() !== $currentChallenge->getKey()
            ) {
                throw ValidationException::withMessages([
                    'challenge_id' => 'This registration challenge is no longer active.',
                ]);
            }

            // OtpService enforces the resend cooldown and invalidates
            // the previous challenge before creating a new one.
            return $this->otpService
                ->createForPendingRegistration($pendingRegistration);
        });

        // Send the new OTP only after the transaction commits.
        $this->otpDeliveryService->send(
            $result['challenge']->phone,
            $result['otp']
        );

        return $result['challenge'];
    }

    /**
     * Verify OTP and create customer account.
     */
    public function verifyRegistration(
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
                ->firstOrFail();

            if (
                $challenge->purpose !== 'registration' ||
                $challenge->pending_registration_id === null
            ) {
                return ['status' => 'invalid'];
            }

            $pendingRegistration = PendingRegistration::query()
                ->whereKey($challenge->pending_registration_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $pendingRegistration->expires_at === null ||
                $pendingRegistration->expires_at->isPast()
            ) {
                return ['status' => 'expired'];
            }

            $verified = $this->otpService->verifyChallenge(
                $publicId,
                $submittedOtp,
                'registration'
            );

            if (!$verified) {
                return ['status' => 'invalid'];
            }

            $user = new User();

            $user->fill([
                'name' => $pendingRegistration->name,
                'username' => $pendingRegistration->username,
                'email' => $pendingRegistration->email,
                'phone' => $pendingRegistration->phone,
                'password' => $pendingRegistration->password,
            ]);

            $user->forceFill([
                'phone_verified_at' => now(),
                'email_verified_at' => null,
            ]);

            $user->save();

            // Consume OTP so it cannot be reused.
            $challenge->forceFill([
                'consumed_at' => now(),
            ])->save();

            return [
                'status' => 'success',
                'user' => $user,
            ];
        });

        if ($result['status'] === 'expired') {
            throw ValidationException::withMessages([
                'registration' => 'Registration session has expired.',
            ]);
        }

        if ($result['status'] !== 'success') {
            throw ValidationException::withMessages([
                'otp' => 'Invalid, expired or already used OTP.',
            ]);
        }

        return $result['user'];
    }
}
