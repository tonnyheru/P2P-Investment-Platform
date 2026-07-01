<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    use HasUuids;

    protected $fillable = [
        'investment_id',
        'recipient_id',
        'type',
        'amount',
        'currency_code',
        'rate_applied',
        'status',
        'paid_by',
        'paid_at',
    ];

    protected $casts = [
        'amount'       => 'decimal:8',
        'rate_applied' => 'decimal:4',
        'paid_at'      => 'datetime',
    ];

    public function investment()
    {
        return $this->belongsTo(Investment::class);
    }
}