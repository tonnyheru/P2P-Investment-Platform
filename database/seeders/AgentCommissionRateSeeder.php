<?php

namespace Database\Seeders;

use App\Models\Tenant\AgentCommissionRate;
use Illuminate\Database\Seeder;

class AgentCommissionRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            ['tier' => 'bronze', 'direct_rate' => 0.0400, 'override_rate' => 0.0050],
            ['tier' => 'silver', 'direct_rate' => 0.0500, 'override_rate' => 0.0050],
            ['tier' => 'gold',   'direct_rate' => 0.0600, 'override_rate' => 0.0070],
        ];

        foreach ($rates as $rate) {
            AgentCommissionRate::updateOrCreate(
                ['tier' => $rate['tier']],
                $rate
            );
        }
    }
}