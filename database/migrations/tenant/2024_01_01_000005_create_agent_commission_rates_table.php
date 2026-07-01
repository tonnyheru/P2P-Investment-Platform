<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // rate komisi agent bisa berbeda per tenant, dikonfigurasi admin
        Schema::create('agent_commission_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('tier', ['bronze', 'silver', 'gold']);
            $table->decimal('direct_rate', 8, 4);   // e.g. 0.0400 = 4%
            $table->decimal('override_rate', 8, 4); // e.g. 0.0050 = 0.5%
            $table->uuid('updated_by')->nullable();
            $table->timestamps();

            $table->unique('tier'); // satu baris per tier
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_commission_rates');
    }
};