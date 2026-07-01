<?php

namespace App\Services;

use App\Models\Central\AgentNetwork;
use App\Models\Central\Referral;
use App\Models\Tenant\AgentCommissionRate;
use App\Models\Tenant\Commission;
use App\Models\Tenant\Investment;

class CommissionService
{
    /**
     * Hitung dan simpan semua komisi untuk satu investasi.
     * Dipanggil oleh listener InvestmentCreated (via queue).
     *
     * Urutan:
     * 1. Komisi referral investor
     * 2. Komisi agent direct
     * 3. Komisi agent override (ke parent agent)
     */
    public function calculate(Investment $investment): void
    {
        $investedAmount = (string) $investment->amount_tenant_currency;
        $currency       = $investment->tenant_currency;

        // --- 1. Referral commission ---
        $referral = Referral::where('referred_user_id', $investment->investor_id)
            ->whereNotNull('used_at')
            ->first();

        if ($referral) {
            // Rate referral diambil dari settings platform (default misal 1%)
            $referralRate = (string) config('platform.referral_commission_rate', '0.01');
            $referralAmount = bcmul($investedAmount, $referralRate, 8);

            Commission::create([
                'investment_id' => $investment->id,
                'recipient_id'  => $referral->referrer_id,
                'type'          => 'referral',
                'amount'        => $referralAmount,
                'currency_code' => $currency,
                'rate_applied'  => $referralRate,
                'status'        => 'pending',
            ]);
        }

        // --- 2. Agent direct & override commission ---
        $agentInvestor = \App\Models\Central\AgentInvestor::where('investor_id', $investment->investor_id)
            ->first();

        if (! $agentInvestor) {
            return; // Investor tidak direkrut oleh agent
        }

        $agentNetwork = AgentNetwork::where('agent_id', $agentInvestor->agent_id)->first();

        if (! $agentNetwork) {
            return;
        }

        // Ambil rate berdasarkan tier agent dari tenant DB
        $rates = AgentCommissionRate::where('tier', $agentNetwork->tier)->first();

        if (! $rates) {
            return;
        }

        // Direct commission — dari investasi investor yang direkrut langsung
        $directAmount = bcmul($investedAmount, (string) $rates->direct_rate, 8);

        Commission::create([
            'investment_id' => $investment->id,
            'recipient_id'  => $agentNetwork->agent_id,
            'type'          => 'agent_direct',
            'amount'        => $directAmount,
            'currency_code' => $currency,
            'rate_applied'  => $rates->direct_rate,
            'status'        => 'pending',
        ]);

        // Override commission — ke parent agent (upline) jika ada
        if ($agentNetwork->parent_agent_id) {
            $parentNetwork = AgentNetwork::where('agent_id', $agentNetwork->parent_agent_id)->first();

            if ($parentNetwork) {
                $parentRates    = AgentCommissionRate::where('tier', $parentNetwork->tier)->first();
                $overrideAmount = bcmul($investedAmount, (string) $parentRates->override_rate, 8);

                Commission::create([
                    'investment_id' => $investment->id,
                    'recipient_id'  => $parentNetwork->agent_id,
                    'type'          => 'agent_override',
                    'amount'        => $overrideAmount,
                    'currency_code' => $currency,
                    'rate_applied'  => $parentRates->override_rate,
                    'status'        => 'pending',
                ]);
            }
        }
    }

    /**
     * Validasi: apakah total komisi masih dalam batas platform_margin?
     * Dipanggil saat admin mau publish project.
     */
    public function validateMarginFit(
        string $platformMarginRate,
        string $agentTier,
        string $referralRate,
        float  $percentInvestorsWithReferral = 0.3,
    ): bool {
        $rates = AgentCommissionRate::where('tier', $agentTier)->first();

        if (! $rates) {
            return false;
        }

        // Estimasi worst-case: semua investor punya referral
        $estimatedTotal = bcadd(
            bcadd((string) $rates->direct_rate, (string) $rates->override_rate, 8),
            bcmul($referralRate, (string) $percentInvestorsWithReferral, 8),
            8
        );

        return bccomp($estimatedTotal, $platformMarginRate, 8) <= 0;
    }
}