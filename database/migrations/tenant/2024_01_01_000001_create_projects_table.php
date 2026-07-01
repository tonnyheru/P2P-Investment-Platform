<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('issuer_id'); // references users.id (central DB)
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('status', ['submitted', 'published', 'closed', 'rejected'])->default('submitted');
            $table->string('currency_code', 10); // tenant's currency, frozen at create time

            // return variables (filled/editable by admin before publish)
            $table->decimal('funding_target', 20, 8);
            $table->integer('lock_period_months');
            $table->decimal('gross_return_rate', 8, 4);      // e.g. 0.1500 = 15%
            $table->decimal('investor_return_rate', 8, 4);   // e.g. 0.0500 = 5%
            $table->decimal('platform_margin', 8, 4);        // gross - investor, frozen at publish

            // funding progress
            $table->decimal('funded_amount', 20, 8)->default(0);

            $table->uuid('published_by')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};