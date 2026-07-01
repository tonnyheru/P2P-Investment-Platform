<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    use HasUuids;

    protected $connection = 'central';

    protected $fillable = [
        'from_currency',
        'to_currency',
        'rate',
        'source',
        'fetched_at',
    ];

    protected $casts = [
        'rate'       => 'decimal:8',
        'fetched_at' => 'datetime',
    ];

    /**
     * Ambil kurs terbaru untuk pasangan mata uang tertentu.
     */
    public static function latest(string $from, string $to): ?self
    {
        return static::where('from_currency', $from)
            ->where('to_currency', $to)
            ->orderByDesc('fetched_at')
            ->first();
    }
}