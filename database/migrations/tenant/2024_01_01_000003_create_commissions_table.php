<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('investment_id');
            $table->uuid('recipient_id');   // agent or referrer (central users.id)
            $table->enum('type', [
                'agent_direct',    // dari investor yang direkrut langsung
                'agent_override',  // dari investor yang direkrut downline
                'referral',        // dari investor yang pakai referral link
            ]);
            $table->decimal('amount', 20, 8);
            $table->string('currency_code', 10); // in tenant currency
            $table->decimal('rate_applied', 8, 4); // rate snapshot at time of commission
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->uuid('paid_by')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->foreign('investment_id')->references('id')->on('investments')->cascadeOnDelete();
            $table->index(['recipient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
    }
};