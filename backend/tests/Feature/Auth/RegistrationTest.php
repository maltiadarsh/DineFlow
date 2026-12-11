<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\OtpChallenge;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private ?string $deliveredOtp = null;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.otp.hash_key' => str_repeat('a', 64),
            'services.otp.delivery_driver' => 'log',
        ]);

        $delivery = Mockery::mock(OtpDeliveryService::class);

        $delivery->shouldReceive('send')
            ->zeroOrMoreTimes()
            ->with(
                Mockery::type('string'),
                Mockery::type('string')
            )
            ->andReturnUsing(function (
                string $phone,
                string $otp
            ): void {
                $this->deliveredOtp = $otp;
            });

        $this->app->instance(
            OtpDeliveryService::class,
            $delivery
        );
    }

    public function test_customer_can_register_with_valid_otp(): void
    {
        $phone = '+919876543210';

        $challengeId = $this->startRegistration($phone);

        $this->assertNotNull($this->deliveredOtp);

        $response = $this->verifyRegistrationOtp(
            $challengeId,
            $this->deliveredOtp
        );

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'message',
                'Customer account created and authenticated successfully.'
            );

        $this->assertNotNull(
            $response->json('data.user.phone_verified_at')
        );

        $this->assertDatabaseHas('users', [
            'phone' => $phone,
            'email' => null,
        ]);

        $user = User::query()
            ->where('phone', $phone)
            ->firstOrFail();

        // Registration should automatically authenticate the customer.
        $this->assertAuthenticatedAs($user, 'web');

        // Authenticated customer should access the user endpoint.
        $this->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_invalid_otp_does_not_create_customer(): void
    {
        $phone = '+919876543211';

        $challengeId = $this->startRegistration($phone);

        $response = $this->postJson(
            '/api/v1/register/verify-otp',
            [
                'challenge_id' => $challengeId,
                'otp' => $this->getWrongOtp(),
            ]
        );

        $response->assertUnprocessable();

        $this->assertDatabaseMissing('users', [
            'phone' => $phone,
        ]);
    }

    public function test_verified_otp_cannot_be_reused(): void
    {
        $phone = '+919876543212';

        $challengeId = $this->startRegistration($phone);

        $this->assertNotNull($this->deliveredOtp);

        $otp = $this->deliveredOtp;

        // First verification should succeed.
        $this->verifyRegistrationOtp(
            $challengeId,
            $otp
        )->assertCreated();

        // Reusing the same OTP challenge must fail.
        $this->postJson(
            '/api/v1/register/verify-otp',
            [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ]
        )->assertUnprocessable();

        $this->assertDatabaseHas('users', [
            'phone' => $phone,
        ]);
    }

    public function test_expired_otp_is_rejected(): void
    {
        $challengeId = $this->startRegistration(
            '+919876543213'
        );

        $challenge = OtpChallenge::query()
            ->where('public_id', $challengeId)
            ->firstOrFail();

        $challenge->forceFill([
            'expires_at' => now()->subMinute(),
        ])->save();

        $this->assertNotNull($this->deliveredOtp);

        $this->postJson(
            '/api/v1/register/verify-otp',
            [
                'challenge_id' => $challengeId,
                'otp' => $this->deliveredOtp,
            ]
        )->assertUnprocessable();
    }

    public function test_otp_is_rejected_after_maximum_attempts(): void
    {
        $challengeId = $this->startRegistration(
            '+919876543214'
        );

        $wrongOtp = $this->getWrongOtp();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(
                '/api/v1/register/verify-otp',
                [
                    'challenge_id' => $challengeId,
                    'otp' => $wrongOtp,
                ]
            )->assertUnprocessable();
        }

        $this->assertNotNull($this->deliveredOtp);

        $this->postJson(
            '/api/v1/register/verify-otp',
            [
                'challenge_id' => $challengeId,
                'otp' => $this->deliveredOtp,
            ]
        )->assertUnprocessable();

        $this->assertDatabaseHas('otp_challenges', [
            'public_id' => $challengeId,
            'attempts' => 5,
        ]);
    }

    public function test_expired_registration_session_is_rejected(): void
    {
        $challengeId = $this->startRegistration(
            '+919876543215'
        );

        $challenge = OtpChallenge::query()
            ->where('public_id', $challengeId)
            ->firstOrFail();

        $pendingRegistration = PendingRegistration::query()
            ->findOrFail($challenge->pending_registration_id);

        $pendingRegistration->forceFill([
            'expires_at' => now()->subMinute(),
        ])->save();

        $this->assertNotNull($this->deliveredOtp);

        $this->postJson(
            '/api/v1/register/verify-otp',
            [
                'challenge_id' => $challengeId,
                'otp' => $this->deliveredOtp,
            ]
        )->assertUnprocessable();
    }

    public function test_registered_phone_cannot_register_again(): void
    {
        $phone = '+919876543216';

        User::factory()->create([
            'phone' => $phone,
        ]);

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Duplicate User',
            'phone' => $phone,
            'registration_method' => 'otp',
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseMissing('pending_registrations', [
            'phone' => $phone,
        ]);
    }

    public function test_invalid_phone_format_is_rejected(): void
    {
        $phone = '9876543210';

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Invalid Phone User',
            'phone' => $phone,
            'registration_method' => 'otp',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);

        $this->assertDatabaseMissing('pending_registrations', [
            'phone' => $phone,
        ]);
    }

    public function test_email_password_registration_requires_email_and_password(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Email Registration User',
            'phone' => '+919876543217',
            'registration_method' => 'email_password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email',
                'password',
            ]);
    }

    public function test_weak_password_is_rejected(): void
    {
        $phone = '+919876543218';

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Weak Password User',
            'phone' => $phone,
            'registration_method' => 'email_password',
            'email' => 'weakpassword@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseMissing('pending_registrations', [
            'phone' => $phone,
        ]);
    }

    public function test_registration_otp_resend_is_blocked_during_cooldown(): void
    {
        $challengeId = $this->startRegistration(
            '+919876543219'
        );

        $response = $this->postJson(
            '/api/v1/register/resend-otp',
            [
                'challenge_id' => $challengeId,
            ]
        );

        $response->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('retry_after_seconds', 60)
            ->assertHeader('Retry-After', '60');

        $this->assertDatabaseCount('otp_challenges', 1);
    }

    public function test_registration_otp_can_be_resent_after_cooldown(): void
    {
        $phone = '+919876543220';

        $oldChallengeId = $this->startRegistration($phone);

        $oldOtp = $this->deliveredOtp;

        $this->assertNotNull($oldOtp);

        // Move time forward beyond the 60-second cooldown.
        $this->travel(61)->seconds();

        $response = $this->postJson(
            '/api/v1/register/resend-otp',
            [
                'challenge_id' => $oldChallengeId,
            ]
        );

        $response->assertAccepted()
            ->assertJsonPath('success', true);

        $newChallengeId = $response->json(
            'data.challenge_id'
        );

        $newOtp = $this->deliveredOtp;

        $this->assertNotNull($newChallengeId);
        $this->assertNotNull($newOtp);
        $this->assertNotSame($oldChallengeId, $newChallengeId);

        // Old challenge must be consumed.
        $this->assertDatabaseHas('otp_challenges', [
            'public_id' => $oldChallengeId,
        ]);

        $oldChallenge = OtpChallenge::query()
            ->where('public_id', $oldChallengeId)
            ->firstOrFail();

        $this->assertNotNull($oldChallenge->consumed_at);

        // Old challenge ID must no longer be usable.
        $this->postJson(
            '/api/v1/register/verify-otp',
            [
                'challenge_id' => $oldChallengeId,
                'otp' => $oldOtp,
            ]
        )->assertUnprocessable();

        // New challenge and OTP should successfully verify.
        $this->verifyRegistrationOtp(
            $newChallengeId,
            $newOtp
        )->assertCreated();

        $this->assertDatabaseHas('users', [
            'phone' => $phone,
        ]);
    }

    public function test_expired_registration_session_cannot_resend_otp(): void
    {
        $challengeId = $this->startRegistration(
            '+919876543221'
        );

        $challenge = OtpChallenge::query()
            ->where('public_id', $challengeId)
            ->firstOrFail();

        $pendingRegistration = PendingRegistration::query()
            ->findOrFail($challenge->pending_registration_id);

        $pendingRegistration->forceFill([
            'expires_at' => now()->subMinute(),
        ])->save();

        $this->travel(61)->seconds();

        $response = $this->postJson(
            '/api/v1/register/resend-otp',
            [
                'challenge_id' => $challengeId,
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['registration']);
    }

    private function startRegistration(string $phone): string
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Registration Test User',
            'phone' => $phone,
            'registration_method' => 'otp',
        ]);

        $response->assertAccepted()
            ->assertJsonPath('success', true);

        return $response->json('data.challenge_id');
    }

    private function getWrongOtp(): string
    {
        return $this->deliveredOtp === '000000'
            ? '000001'
            : '000000';
    }

    private function verifyRegistrationOtp(
        string $challengeId,
        string $otp
    ) {
        return $this->withHeader(
            'Origin',
            'http://localhost:5173'
        )->postJson(
            '/api/v1/register/verify-otp',
            [
                'challenge_id' => $challengeId,
                'otp' => $otp,
            ]
        );
    }
}
