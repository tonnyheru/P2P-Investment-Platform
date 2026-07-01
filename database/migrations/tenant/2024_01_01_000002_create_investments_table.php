<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('project_id');
            $table->uuid('investor_id'); // references users.id (central DB)

            // amount in investor's home currency (what they put in from wallet)
            $table->decimal('amount_home_currency', 20, 8);
            $table->string('home_currency', 10);

            // amount in tenant currency (converted at invest time)
            $table->decimal('amount_tenant_currency', 20, 8);
            $table->string('tenant_currency', 10);

            // kurs saat invest — TIDAK PERNAH BERUBAH
            $table->decimal('exchange_rate_invest', 20, 8);
            $table->uuid('exchange_rate_id'); // references exchange_rates.id (central DB)

            // return calculation (in tenant currency, calculated at invest time)
            $table->decimal('return_amount_tenant_currency', 20, 8);

            $table->enum('status', ['locked', 'unlocked', 'cancelled'])->default('locked');
            $table->timestamp('locked_until'); // published_at + lock_period_months

            // unlock fields (filled when scheduler runs)
            $table->decimal('exchange_rate_unlock', 20, 8)->nullable();
            $table->decimal('amount_returned_home_currency', 20, 8)->nullable();
            $table->timestamp('unlocked_at')->nullable();

            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->index(['status', 'locked_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};