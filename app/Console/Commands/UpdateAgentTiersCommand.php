<?php

namespace App\Console\Commands;

use App\Models\Central\AgentNetwork;
use Illuminate\Console\Command;

class UpdateAgentTiersCommand extends Command
{
    protected $signature   = 'agents:update-tiers';
    protected $description = 'Update agent tiers based on downline count (Bronze → Silver → Gold).';

    // Threshold berdasarkan soal: kelipatan 6
    private const SILVER_THRESHOLD = 6;
    private const GOLD_THRESHOLD   = 12;

    public function handle(): int
    {
        $agents = AgentNetwork::all();
        $updated = 0;

        foreach ($agents as $agent) {
            // Hitung jumlah downline langsung (direct children)
            $downlineCount = AgentNetwork::where('parent_agent_id', $agent->agent_id)->count();

            $newTier = $this->determineTier($downlineCount);

            if ($agent->tier !== $newTier || $agent->downline_count !== $downlineCount) {
                $agent->update([
                    'tier'           => $newTier,
                    'downline_count' => $downlineCount,
                ]);
                $updated++;
            }
        }

        $this->info("Updated {$updated} agent tiers.");

        return Command::SUCCESS;
    }

    private function determineTier(int $downlineCount): string
    {
        if ($downlineCount >= self::GOLD_THRESHOLD) {
            return 'gold';
        }

        if ($downlineCount >= self::SILVER_THRESHOLD) {
            return 'silver';
        }

        return 'bronze';
    }
}