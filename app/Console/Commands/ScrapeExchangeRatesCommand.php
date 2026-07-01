<?php

namespace App\Console\Commands;

use App\Models\Central\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Log;

class ScrapeExchangeRatesCommand extends Command
{
    protected $signature   = 'rates:scrape';
    protected $description = 'Scrape latest exchange rates using the Node.js scraper.';

    // Pasangan mata uang yang perlu di-scrape
    // Tambahkan sesuai mata uang tenant yang terdaftar
    private array $currencyPairs = [
        ['IDR', 'MYR'], ['IDR', 'SGD'], ['IDR', 'USD'],
        ['MYR', 'IDR'], ['MYR', 'SGD'], ['MYR', 'USD'],
        ['SGD', 'IDR'], ['SGD', 'MYR'], ['SGD', 'USD'],
        ['THB', 'IDR'], ['THB', 'MYR'], ['THB', 'SGD'],
    ];

    public function handle(): int
    {
        $scraperPath = base_path('scripts/scraper/exchange_rate_scraper.js');

        foreach ($this->currencyPairs as [$from, $to]) {
            try {
                // Jalankan scraper Node.js, output JSON ke stdout
                $result = Process::run("node {$scraperPath} {$from} {$to}");

                if (! $result->successful()) {
                    Log::warning("Scraper gagal untuk {$from}→{$to}: " . $result->errorOutput());
                    continue;
                }

                $data = json_decode($result->output(), true);

                if (! isset($data['rate'])) {
                    Log::warning("Format output scraper tidak valid untuk {$from}→{$to}");
                    continue;
                }

                ExchangeRate::create([
                    'from_currency' => $from,
                    'to_currency'   => $to,
                    'rate'          => $data['rate'],
                    'source'        => $data['source'] ?? 'scraper',
                    'fetched_at'    => now(),
                ]);

                $this->line("✓ {$from} → {$to}: {$data['rate']}");

            } catch (\Throwable $e) {
                Log::error("Error scraping {$from}→{$to}: {$e->getMessage()}");
                $this->error("✗ {$from} → {$to}: {$e->getMessage()}");
            }
        }

        $this->info('Exchange rate scraping selesai.');

        return Command::SUCCESS;
    }
}