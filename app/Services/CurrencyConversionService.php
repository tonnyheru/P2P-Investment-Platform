<?php

namespace App\Services;

use App\Models\Central\ExchangeRate;
use RuntimeException;

class CurrencyConversionService
{
    /**
     * Ambil kurs terbaru antara dua mata uang.
     * Kurs ini akan disimpan permanen di record investasi.
     */
    public function getLatestRate(string $from, string $to): ExchangeRate
    {
        $rate = ExchangeRate::where('from_currency', $from)
            ->where('to_currency', $to)
            ->latest('fetched_at')
            ->first();

        if (! $rate) {
            throw new RuntimeException(
                "Exchange rate not found for {$from} → {$to}. Pastikan scraper sudah berjalan."
            );
        }

        return $rate;
    }

    /**
     * Konversi jumlah dari satu mata uang ke mata uang lain.
     * Menggunakan BCMath untuk akurasi finansial.
     *
     * @param  string $amount  Jumlah dalam bentuk string untuk BCMath
     * @param  string $rate    Kurs dalam bentuk string
     * @return string          Hasil konversi
     */
    public function convert(string $amount, string $rate): string
    {
        // Skala 8 desimal untuk presisi tinggi
        return bcmul($amount, $rate, 8);
    }

    /**
     * Konversi balik (digunakan saat unlock investasi).
     */
    public function convertReverse(string $amount, string $rate): string
    {
        if (bccomp($rate, '0', 8) === 0) {
            throw new RuntimeException('Exchange rate cannot be zero.');
        }

        return bcdiv($amount, $rate, 8);
    }

    /**
     * Format amount sesuai standar desimal mata uang.
     * JPY = 0 desimal, KWD = 3 desimal, default = 2 desimal.
     */
    public function formatAmount(string $amount, string $currencyCode): string
    {
        $decimals = $this->getCurrencyDecimals($currencyCode);
        return number_format((float) $amount, $decimals, '.', '');
    }

    public function getCurrencyDecimals(string $currencyCode): int
    {
        return match(strtoupper($currencyCode)) {
            'JPY', 'KRW', 'VND', 'IDR' => 0,
            'KWD', 'BHD', 'OMR'        => 3,
            default                     => 2,
        };
    }
}