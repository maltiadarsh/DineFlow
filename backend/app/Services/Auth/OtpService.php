<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Exceptions\Auth\OtpResendCooldownException;
use App\Models\OtpChallenge;
use App\Models\PendingRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class OtpService
{
    private const OTP_LENGTH = 6;

    private const OTP_TTL_MINUTES = 5;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Generate a cryptographically secure six-digit OTP.
     */
    public function generateOtp(): string
    {
        $otp = random_int(0, 999999);

        return str_pad(
            (string) $otp,
            self::OTP_LENGTH,
            '0',
            STR_PAD_LEFT
        );
    }

    /**
     * Generate an HMAC-SHA256 hash of the OTP.
     */
    public function hashOtp(string $otp): string
    {
        $this->validateOtpFormat($otp);

        return hash_hmac(
            'sha256',
            $otp,
            $this->getHashKey()
        );
    }

    /**
     * Verify a submitted OTP against its stored hash.
     */
    public function verifyOtp(
        string $submittedOtp,
        string $storedHash
    ): bool {
        if (!preg_match('/\A\d{6}\z/', $submittedOtp)) {
            return false;
        }

        if (!preg_match('/\A[a-f0-9]{64}\z/i', $storedHash)) {
            return false;
        }

        $computedHash = $this->hashOtp($submittedOtp);

        return hash_equals($storedHash, $computedHash);
    }

    /**
     * Verify an OTP challenge using a database transaction.
     *
     * Returns false when the OTP is invalid or the challenge
     * is expired, consumed, verified, or exhausted.
     */
    public function verifyChallenge(
        string $publicId,
        string $submittedOtp,
        string $purpose
    ): bool {
        return DB::transaction(function () use (
            $publicId,
            $submittedOtp,
            $purpose
        ): bool {

            $challenge = OtpChallenge::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            // Validate challenge purpose.
            if ($challenge->purpose !== $purpose) {
                return false;
            }

            // Reject inactive or expired challenges.
            if (
                $challenge->verified_at !== null ||
                $challenge->consumed_at !== null ||
                $challenge->expires_at === null ||
                $challenge->expires_at->isPast() ||
                $challenge->attempts >= $challenge->max_attempts
            ) {
                return false;
            }

            // Validate submitted OTP.
            if (!$this->verifyOtp(
                $submittedOtp,
                $challenge->otp_hash
            )) {
                $challenge->increment('attempts');

                return false;
            }

            // Mark challenge as verified.
            $challenge->forceFill([
                'verified_at' => now(),
            ])->save();

            return true;
        });
    }

    /**
     * Create an OTP challenge for a pending registration.
     *
     * @return array{challenge: OtpChallenge, otp: string}
     */
    public function createForPendingRegistration(
        PendingRegistration $registration
    ): array {
        return DB::transaction(function () use ($registration): array {

            $lockedRegistration = PendingRegistration::query()
                ->whereKey($registration->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $challenges = $lockedRegistration->otpChallenges();

            $this->assertResendAllowed(
                $challenges
                    ->where('purpose', 'registration')
                    ->whereNull('consumed_at')
                    ->latest('id')
                    ->first()
            );

            // Invalidate previous active registration challenges.
            $lockedRegistration->otpChallenges()
                ->where('purpose', 'registration')
                ->whereNull('consumed_at')
                ->update([
                    'consumed_at' => now(),
                ]);

            return $this->storeChallenge(
                $lockedRegistration->otpChallenges(),
                $lockedRegistration->phone,
                'registration'
            );
        });
    }

    /**
     * Create an OTP challenge for an existing user login.
     *
     * @return array{challenge: OtpChallenge, otp: string}
     */
    public function createForUser(User $user): array
    {
        return DB::transaction(function () use ($user): array {

            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $challenges = $lockedUser->otpChallenges();

            $this->assertResendAllowed(
                $challenges
                    ->where('purpose', 'login')
                    ->whereNull('consumed_at')
                    ->latest('id')
                    ->first()
            );

            // Invalidate previous active login challenges.
            $lockedUser->otpChallenges()
                ->where('purpose', 'login')
                ->whereNull('consumed_at')
                ->update([
                    'consumed_at' => now(),
                ]);

            return $this->storeChallenge(
                $lockedUser->otpChallenges(),
                $lockedUser->phone,
                'login'
            );
        });
    }

    /**
     * Persist an OTP challenge and return its plaintext OTP
     * for internal delivery processing.
     *
     * @return array{challenge: OtpChallenge, otp: string}
     */
    private function storeChallenge(
        HasMany $relationship,
        string $phone,
        string $purpose
    ): array {
        if ($phone === '') {
            throw new InvalidArgumentException(
                'A valid phone number is required.'
            );
        }

        $otp = $this->generateOtp();

        $challenge = $relationship->create([
            'phone' => $phone,
            'purpose' => $purpose,
            'otp_hash' => $this->hashOtp($otp),
            'expires_at' => now()->addMinutes(
                self::OTP_TTL_MINUTES
            ),
            'attempts' => 0,
            'max_attempts' => self::MAX_ATTEMPTS,
            'resend_available_at' => now()->addSeconds(
                self::RESEND_COOLDOWN_SECONDS
            ),
        ]);

        return [
            'challenge' => $challenge,
            'otp' => $otp,
        ];
    }

    /**
     * Prevent OTP requests during the resend cooldown.
     */
    private function assertResendAllowed(
        ?OtpChallenge $latestChallenge
    ): void {
        if (
            $latestChallenge !== null &&
            $latestChallenge->resend_available_at !== null &&
            now()->lt($latestChallenge->resend_available_at)
        ) {
            $retryAfter = max(
                1,
                $latestChallenge->resend_available_at->getTimestamp()
                    - now()->getTimestamp()
            );

            throw new OtpResendCooldownException($retryAfter);
        }
    }

    /**
     * Validate OTP format.
     */
    private function validateOtpFormat(string $otp): void
    {
        if (!preg_match('/\A\d{6}\z/', $otp)) {
            throw new InvalidArgumentException(
                'OTP must contain exactly six digits.'
            );
        }
    }

    /**
     * Retrieve and validate the OTP HMAC secret.
     */
    private function getHashKey(): string
    {
        $configuredKey = config('services.otp.hash_key');

        if (
            !is_string($configuredKey) ||
            !preg_match('/\A[a-f0-9]{64}\z/i', $configuredKey)
        ) {
            throw new RuntimeException(
                'OTP HMAC key is missing or incorrectly configured.'
            );
        }

        $key = hex2bin($configuredKey);

        if ($key === false) {
            throw new RuntimeException(
                'Unable to decode OTP HMAC key.'
            );
        }

        return $key;
    }
}
