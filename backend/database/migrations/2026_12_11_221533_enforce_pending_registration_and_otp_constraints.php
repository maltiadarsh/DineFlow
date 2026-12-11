<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A phone number can have only one pending registration.
        Schema::table('pending_registrations', function (Blueprint $table) {
            $table->dropIndex(
                'pending_registrations_phone_registration_method_index'
            );

            $table->unique(
                'phone',
                'pending_registrations_phone_unique'
            );
        });

        // Only supported OTP purposes are allowed.
        DB::statement("
            ALTER TABLE otp_challenges
            ADD CONSTRAINT chk_otp_challenges_purpose
            CHECK (purpose IN ('registration', 'login'))
        ");

        // Every OTP challenge must belong to exactly one valid owner.
        DB::statement("
            ALTER TABLE otp_challenges
            ADD CONSTRAINT chk_otp_challenges_owner
            CHECK (
                (
                    purpose = 'registration'
                    AND pending_registration_id IS NOT NULL
                    AND user_id IS NULL
                )
                OR
                (
                    purpose = 'login'
                    AND user_id IS NOT NULL
                    AND pending_registration_id IS NULL
                )
            )
        ");

        // OTP attempts must never exceed the configured maximum.
        DB::statement("
            ALTER TABLE otp_challenges
            ADD CONSTRAINT chk_otp_challenges_attempts
            CHECK (attempts <= max_attempts)
        ");

        // Maximum attempts must always be positive.
        DB::statement("
            ALTER TABLE otp_challenges
            ADD CONSTRAINT chk_otp_challenges_max_attempts
            CHECK (max_attempts > 0)
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE otp_challenges
            DROP CHECK chk_otp_challenges_max_attempts
        ");

        DB::statement("
            ALTER TABLE otp_challenges
            DROP CHECK chk_otp_challenges_attempts
        ");

        DB::statement("
            ALTER TABLE otp_challenges
            DROP CHECK chk_otp_challenges_owner
        ");

        DB::statement("
            ALTER TABLE otp_challenges
            DROP CHECK chk_otp_challenges_purpose
        ");

        Schema::table('pending_registrations', function (Blueprint $table) {
            $table->dropUnique(
                'pending_registrations_phone_unique'
            );

            $table->index(
                ['phone', 'registration_method'],
                'pending_registrations_phone_registration_method_index'
            );
        });
    }
};
