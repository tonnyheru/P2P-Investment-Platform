<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('referrer_id');  // investor yang punya referral link
            $table->uuid('referred_user_id'); // investor yang mendaftar via link
            $table->string('referral_code');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->foreign('referrer_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('referred_user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique('referred_user_id'); // satu user hanya bisa pakai satu referral
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};