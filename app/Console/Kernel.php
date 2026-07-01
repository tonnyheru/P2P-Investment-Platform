<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Unlock investasi yang sudah melewati lock period — setiap hari jam 00:05
        $schedule->command('investments:unlock')
            ->dailyAt('00:05')
            ->withoutOverlapping()
            ->runInBackground();

        // Update tier agent berdasarkan jumlah downline — setiap hari jam 00:10
        $schedule->command('agents:update-tiers')
            ->dailyAt('00:10')
            ->withoutOverlapping();

        // Scrape kurs — setiap 1 jam
        $schedule->command('rates:scrape')
            ->hourly()
            ->withoutOverlapping()
            ->runInBackground();
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}