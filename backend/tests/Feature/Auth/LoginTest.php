<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class LoginTest extends TestCase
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

    public function test_verified_customer_can_login_with_valid_otp(): void
    {
        $user = $this->createVerifiedUser('+919876543210');

        $challengeId = $this->requestLoginOtp($user->phone);

        $this->assertNotNull($this->deliveredOtp);

        $response = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
        ])->postJson('/api/v1/login/otp/verify', [
            'challenge_id' => $challengeId,
            'otp' => $this->deliveredOtp,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.phone', $user->phone);

        $this->assertAuthenticatedAs($user, 'web');

        $this->assertDatabaseHas('otp_challenges', [
            'public_id' => $challengeId,
        ]);

        $challenge = OtpChallenge::query()
            ->where('public_id', $challengeId)
            ->firstOrFail();

        $this->assertNotNull($challenge->consumed_at);
    }

    public function test_unknown_phone_receives_generic_response(): void
    {
        $response = $this->postJson('/api/v1/login/otp/request', [
            'phone' => '+919876543211',
        ]);

        $response->assertAccepted()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'message',
                'If the account is eligible, an OTP will be sent.'
            )
            ->assertJsonPath('data.challenge_id', null);

        $this->assertDatabaseCount('otp_challenges', 0);
    }

    public function test_unverified_phone_cannot_receive_login_otp(): void
    {
        $user = User::factory()->create([
            'phone' => '+919876543212',
            'phone_verified_at' => null,
        ]);

        $response = $this->postJson('/api/v1/login/otp/request', [
            'phone' => $user->phone,
        ]);

        $response->assertAccepted()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.challenge_id', null);

        $this->assertDatabaseCount('otp_challenges', 0);
    }

    public function test_invalid_otp_is_rejected(): void
    {
        $user = $this->createVerifiedUser('+919876543213');

        $challengeId = $this->requestLoginOtp($user->phone);

        $response = $this->postJson(
            '/api/v1/login/otp/verify',
            [
                'challenge_id' => $challengeId,
                'otp' => $this->getWrongOtp(),
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['otp']);

        $this->assertGuest('web');
    }

    public function test_expired_login_otp_is_rejected(): void
    {
        $user = $this->createVerifiedUser('+919876543214');

        $challengeId = $this->requestLoginOtp($user->phone);

        $challenge = OtpChallenge::query()
            ->where('public_id', $challengeId)
            ->firstOrFail();

        $challenge->forceFill([
            'expires_at' => now()->subMinute(),
        ])->save();

        $this->assertNotNull($this->deliveredOtp);

        $response = $this->postJson(
            '/api/v1/login/otp/verify',
            [
                'challenge_id' => $challengeId,
                'otp' => $this->deliveredOtp,
            ]
        );

        $response->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_login_otp_is_rejected_after_maximum_attempts(): void
    {
        $user = $this->createVerifiedUser('+919876543215');

        $challengeId = $this->requestLoginOtp($user->phone);

        $wrongOtp = $this->getWrongOtp();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(
                '/api/v1/login/otp/verify',
                [
                    'challenge_id' => $challengeId,
                    'otp' => $wrongOtp,
                ]
            )->assertUnprocessable();
        }

        $this->assertDatabaseHas('otp_challenges', [
            'public_id' => $challengeId,
            'attempts' => 5,
        ]);

        $this->assertGuest('web');
    }

    public function test_verified_login_otp_cannot_be_reused(): void
    {
        $user = $this->createVerifiedUser('+919876543216');

        $challengeId = $this->requestLoginOtp($user->phone);

        $this->assertNotNull($this->deliveredOtp);

        $payload = [
            'challenge_id' => $challengeId,
            'otp' => $this->deliveredOtp,
        ];

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
        ])->postJson(
            '/api/v1/login/otp/verify',
            $payload
        )->assertOk();

        $this->postJson(
            '/api/v1/login/otp/verify',
            $payload
        )->assertUnprocessable();
    }

    public function test_login_otp_resend_is_blocked_during_cooldown(): void
    {
        $user = $this->createVerifiedUser('+919876543217');

        $challengeId = $this->requestLoginOtp($user->phone);

        $response = $this->postJson(
            '/api/v1/login/otp/resend',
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

    public function test_login_otp_can_be_resent_after_cooldown(): void
    {
        $user = $this->createVerifiedUser('+919876543218');

        $oldChallengeId = $this->requestLoginOtp($user->phone);

        $oldOtp = $this->deliveredOtp;

        $this->assertNotNull($oldOtp);

        $this->travel(61)->seconds();

        $response = $this->postJson(
            '/api/v1/login/otp/resend',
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

        $oldChallenge = OtpChallenge::query()
            ->where('public_id', $oldChallengeId)
            ->firstOrFail();

        $this->assertNotNull($oldChallenge->consumed_at);

        $this->postJson(
            '/api/v1/login/otp/verify',
            [
                'challenge_id' => $oldChallengeId,
                'otp' => $oldOtp,
            ]
        )->assertUnprocessable();

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
        ])->postJson(
            '/api/v1/login/otp/verify',
            [
                'challenge_id' => $newChallengeId,
                'otp' => $newOtp,
            ]
        )->assertOk();

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_authenticated_customer_can_logout(): void
    {
        $user = $this->createVerifiedUser('+919876543219');

        $this->actingAs($user, 'web');

        $response = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
        ])->postJson('/api/v1/logout');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Logout successful.');

        $this->assertGuest('web');
    }

    private function createVerifiedUser(string $phone): User
    {
        return User::factory()->create([
            'phone' => $phone,
            'phone_verified_at' => now(),
        ]);
    }

    private function requestLoginOtp(string $phone): string
    {
        $response = $this->postJson(
            '/api/v1/login/otp/request',
            [
                'phone' => $phone,
            ]
        );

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
}
