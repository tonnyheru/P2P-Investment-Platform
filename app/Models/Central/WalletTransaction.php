<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    use HasUuids;

    protected $connection = 'central';

    protected $fillable = [
        'wallet_id',
        'type',
        'amount',
        'currency_code',
        'reference_type',
        'reference_id',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:8',
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}