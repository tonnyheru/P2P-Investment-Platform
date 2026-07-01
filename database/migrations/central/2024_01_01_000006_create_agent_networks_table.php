<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_networks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('agent_id');
            $table->uuid('parent_agent_id')->nullable(); // null = top-level agent
            $table->enum('tier', ['bronze', 'silver', 'gold'])->default('bronze');
            $table->integer('downline_count')->default(0);
            $table->timestamps();

            $table->foreign('agent_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('parent_agent_id')->references('id')->on('users')->nullOnDelete();
            $table->unique('agent_id');
        });

        Schema::create('agent_investor', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('agent_id');   // agent yang merekrut
            $table->uuid('investor_id'); // investor yang direkrut
            $table->timestamps();

            $table->foreign('agent_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('investor_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique('investor_id'); // satu investor hanya bisa direkrut satu agent
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_investor');
        Schema::dropIfExists('agent_networks');
    }
};