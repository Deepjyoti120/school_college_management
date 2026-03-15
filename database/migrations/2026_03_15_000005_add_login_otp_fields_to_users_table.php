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
            $table->string('login_otp_hash')->nullable()->after('remember_token');
            $table->timestamp('login_otp_expires_at')->nullable()->after('login_otp_hash');
            $table->timestamp('login_otp_sent_at')->nullable()->after('login_otp_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'login_otp_hash',
                'login_otp_expires_at',
                'login_otp_sent_at',
            ]);
        });
    }
};
