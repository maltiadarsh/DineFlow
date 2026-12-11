
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_challenges', function (Blueprint $table) {
            $table->id();

            // Public identifier exposed to the frontend.
            $table->uuid('public_id')->unique();

            // Registration OTP or login OTP ownership.
            $table->foreignId('pending_registration_id')
                ->nullable()
                ->constrained('pending_registrations')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('phone', 20);

            // registration, login
            $table->string('purpose', 20);

            // Store Laravel-generated password hash, never plaintext OTP.
            $table->string('otp_hash', 255);

            $table->timestamp('expires_at');

            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);

            $table->timestamp('resend_available_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('consumed_at')->nullable();

            $table->timestamps();

            $table->index(['pending_registration_id', 'purpose']);
            $table->index(['user_id', 'purpose']);
            $table->index(['phone', 'purpose', 'created_at']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_challenges');
    }
};
