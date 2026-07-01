<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Investment extends Model
{
    use HasUuids;

    protected $fillable = [
        'project_id',
        'investor_id',
        'amount_home_currency',
        'home_currency',
        'amount_tenant_currency',
        'tenant_currency',
        'exchange_rate_invest',
        'exchange_rate_id',
        'return_amount_tenant_currency',
        'status',
        'locked_until',
        'exchange_rate_unlock',
        'amount_returned_home_currency',
        'unlocked_at',
    ];

    protected $casts = [
        'amount_home_currency'          => 'decimal:8',
        'amount_tenant_currency'        => 'decimal:8',
        'exchange_rate_invest'          => 'decimal:8',
        'return_amount_tenant_currency' => 'decimal:8',
        'exchange_rate_unlock'          => 'decimal:8',
        'amount_returned_home_currency' => 'decimal:8',
        'locked_until'                  => 'datetime',
        'unlocked_at'                   => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    public function isUnlockable(): bool
    {
        return $this->status === 'locked' && now()->gte($this->locked_until);
    }
}