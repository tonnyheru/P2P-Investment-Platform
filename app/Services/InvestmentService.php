<?php

namespace App\Services;

use App\Events\InvestmentCreated;
use App\Models\Central\ExchangeRate;
use App\Models\Tenant\Investment;
use App\Models\Tenant\Project;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvestmentService
{
    public function __construct(
        private CurrencyConversionService $currencyService,
        private WalletService $walletService,
    ) {}

    /**
     * Proses investasi dari investor ke sebuah project.
     * Semua dalam satu DB transaction untuk atomicity.
     */
    public function invest(
        string $projectId,
        string $investorId,
        string $amountHomeCurrency,
    ): Investment {
        return DB::transaction(function () use ($projectId, $investorId, $amountHomeCurrency) {

            // 1. Validasi project
            $project = Project::where('id', $projectId)
                ->where('status', 'published')
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Ambil data investor & wallet dari central DB
            $investor = \App\Models\Central\User::findOrFail($investorId);
            $wallet   = $investor->wallet;

            if (bccomp($wallet->balance, $amountHomeCurrency, 8) < 0) {
                throw new RuntimeException('Saldo wallet tidak mencukupi.');
            }

            // 3. Ambil kurs saat invest (snapshot — tidak akan berubah)
            $exchangeRate = $this->currencyService->getLatestRate(
                $investor->home_currency,
                $project->currency_code,
            );

            // 4. Konversi ke tenant currency
            $amountTenantCurrency = $this->currencyService->convert(
                $amountHomeCurrency,
                (string) $exchangeRate->rate,
            );

            // 5. Hitung return yang akan diterima investor (dalam tenant currency)
            $returnAmount = bcmul($amountTenantCurrency, (string) $project->investor_return_rate, 8);

            // 6. Hitung locked_until
            $lockedUntil = now()->addMonths($project->lock_period_months);

            // 7. Kurangi saldo wallet investor
            $this->walletService->debit(
                wallet: $wallet,
                amount: $amountHomeCurrency,
                type:   'invest',
                referenceType: 'investment',
                note: "Investasi ke project: {$project->title}",
            );

            // 8. Update funded_amount di project
            $project->increment('funded_amount', (float) $amountTenantCurrency);

            // 9. Buat record investasi
            $investment = Investment::create([
                'project_id'                    => $project->id,
                'investor_id'                   => $investorId,
                'amount_home_currency'          => $amountHomeCurrency,
                'home_currency'                 => $investor->home_currency,
                'amount_tenant_currency'        => $amountTenantCurrency,
                'tenant_currency'               => $project->currency_code,
                'exchange_rate_invest'          => $exchangeRate->rate,
                'exchange_rate_id'              => $exchangeRate->id,
                'return_amount_tenant_currency' => $returnAmount,
                'status'                        => 'locked',
                'locked_until'                  => $lockedUntil,
            ]);

            // 10. Fire event — listener akan menghitung komisi secara async (queue)
            event(new InvestmentCreated($investment));

            return $investment;
        });
    }
}