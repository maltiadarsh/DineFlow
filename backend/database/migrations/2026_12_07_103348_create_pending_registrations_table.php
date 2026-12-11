
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_registrations', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->string('username', 50)->nullable();
            $table->string('email')->nullable();

            // Always store a password hash, never plaintext.
            $table->string('password')->nullable();

            $table->string('phone', 20);

            // password, otp, google
            $table->string('registration_method', 20);

            // Google identity information
            $table->string('provider')->nullable();
            $table->string('provider_user_id')->nullable();
            $table->string('provider_email')->nullable();

            $table->timestamp('expires_at')->index();

            $table->timestamps();

            $table->index(['phone', 'registration_method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_registrations');
    }
};
