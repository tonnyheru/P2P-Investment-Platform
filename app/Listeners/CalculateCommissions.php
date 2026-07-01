<?php

namespace App\Listeners;

use App\Events\InvestmentCreated;
use App\Services\CommissionService;
use Illuminate\Contracts\Queue\ShouldQueue;

class CalculateCommissions implements ShouldQueue
{
    // Jalankan di queue agar tidak blocking HTTP request
    public string $queue = 'commissions';
    public int    $tries = 3;
    public int    $backoff = 30; // retry setelah 30 detik jika gagal

    public function __construct(
        private CommissionService $commissionService,
    ) {}

    public function handle(InvestmentCreated $event): void
    {
        $this->commissionService->calculate($event->investment);
    }
}