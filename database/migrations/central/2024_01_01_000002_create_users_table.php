<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['superadmin', 'investor', 'agent', 'issuer', 'admin']);
            $table->string('home_currency', 10)->nullable();
            $table->string('country_code', 5)->nullable();
            $table->enum('status', ['active', 'suspended', 'pending'])->default('pending');
            $table->string('referral_code')->unique()->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // pivot: user <-> tenant (untuk admin & issuer yang scope-nya per-tenant)
        Schema::create('tenant_user', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('user_id');
            $table->enum('role', ['admin', 'issuer']);
            $table->timestamp('joined_at')->useCurrent();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['tenant_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_user');
        Schema::dropIfExists('users');
    }
};