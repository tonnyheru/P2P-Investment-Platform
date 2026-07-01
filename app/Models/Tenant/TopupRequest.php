<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TopupRequest extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'amount',
        'currency_code',
        'proof_url',
        'status',
        'rejection_reason',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'amount'      => 'decimal:8',
        'approved_at' => 'datetime',
    ];

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}