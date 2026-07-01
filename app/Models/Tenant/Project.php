<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasUuids;

    protected $fillable = [
        'issuer_id',
        'title',
        'description',
        'status',
        'currency_code',
        'funding_target',
        'lock_period_months',
        'gross_return_rate',
        'investor_return_rate',
        'platform_margin',
        'funded_amount',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'funding_target'      => 'decimal:8',
        'gross_return_rate'   => 'decimal:4',
        'investor_return_rate'=> 'decimal:4',
        'platform_margin'     => 'decimal:4',
        'funded_amount'       => 'decimal:8',
        'published_at'        => 'datetime',
    ];

    public function investments()
    {
        return $this->hasMany(Investment::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /**
     * Validasi: investor_return_rate <= 50% * gross_return_rate
     */
    public function isReturnRateValid(): bool
    {
        return bccomp(
            (string) $this->investor_return_rate,
            bcmul((string) $this->gross_return_rate, '0.5', 8),
            8
        ) <= 0;
    }

    /**
     * Hitung platform_margin = gross_return_rate - investor_return_rate
     */
    public function calculatePlatformMargin(): string
    {
        return bcsub(
            (string) $this->gross_return_rate,
            (string) $this->investor_return_rate,
            8
        );
    }
}