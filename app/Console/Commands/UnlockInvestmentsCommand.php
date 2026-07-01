<?php

namespace App\Console\Commands;

use App\Models\Tenant\Investment;
use App\Services\CurrencyConversionService;
use App\Services\WalletService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UnlockInvestmentsCommand extends Command
{
    protected $signature   = 'investments:unlock';
    protected $description = 'Unlock investments that have passed their lock period and transfer returns to investor wallets.';

    public function __construct(
        private CurrencyConversionService $currencyService,
        private WalletService $walletService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        // Ambil semua investasi yang sudah melewati lock period, dari SEMUA tenant
        // stancl/tenancy: kita loop semua tenant dan jalankan query per tenant DB
        $tenants = \App\Models\Central\Tenant::where('status', 'active')->get();

        $totalUnlocked = 0;

        foreach ($tenants as $tenant) {
            // Switch ke tenant database
            tenancy()->initialize($tenant);

            $investments = Investment::where('status', 'locked')
                ->where('locked_until', '<=', now())
                ->get();

            foreach ($investments as $investment) {
                try {
                    $this->unlockInvestment($investment);
                    $totalUnlocked++;
                } catch (\Throwable $e) {
                    Log::error("Failed to unlock investment {$investment->id}: {$e->getMessage()}");
                }
            }

            tenancy()->end();
        }

        $this->info("Unlocked {$totalUnlocked} investments.");

        return Command::SUCCESS;
    }

    private function unlockInvestment(Investment $investment): void
    {
        DB::transaction(function () use ($investment) {

            // 1. Ambil investor dari central DB
            $investor = \App\Models\Central\User::findOrFail($investment->investor_id);
            $wallet   = $investor->wallet;

            // 2. Ambil kurs saat unlock (kurs baru, bukan kurs saat invest)
            $exchangeRate = $this->currencyService->getLatestRate(
                $investment->tenant_currency,
                $investor->home_currency,
            );

            // 3. Hitung total yang akan dikembalikan (principal + return) dalam tenant currency
            $totalTenantCurrency = bcadd(
                (string) $investment->amount_tenant_currency,
                (string) $investment->return_amount_tenant_currency,
                8,
            );

            // 4. Konversi ke home currency investor menggunakan kurs saat unlock
            $totalHomeCurrency = $this->currencyService->convert(
                $totalTenantCurrency,
                (string) $exchangeRate->rate,
            );

            // 5. Kredit ke wallet investor
            $this->walletService->credit(
                wallet:        $wallet,
                amount:        $totalHomeCurrency,
                type:          'return',
                referenceType: 'investment',
                referenceId:   $investment->id,
                note:          "Return investasi (principal + return) - kurs unlock: {$exchangeRate->rate}",
            );

            // 6. Update record investasi
            $investment->update([
                'status'                          => 'unlocked',
                'exchange_rate_unlock'            => $exchangeRate->rate,
                'amount_returned_home_currency'   => $totalHomeCurrency,
                'unlocked_at'                     => now(),
            ]);
        });
    }
}