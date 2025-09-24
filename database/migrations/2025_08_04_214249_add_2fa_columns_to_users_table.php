<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //nuevos campos para 2FA
            $table->boolean('is_2fa_enabled')->default(false)->after('remember_token');
            $table->string('otp_code')->nullable()->after('is_2fa_enabled');
            $table->timestamp('otp_expires_at')->nullable()->after('otp_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_2fa_enabled', 'otp_code', 'otp_expires_at']);
        });
    }
};
