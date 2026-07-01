<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $connection = 'central';

    protected $fillable = [
        'id',
        'name',
        'subdomain',
        'currency_code',
        'status',
        'registration_fee',
        'kyc_document_url',
        'kyc_verified_at',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'registration_fee' => 'decimal:2',
        'kyc_verified_at'  => 'datetime',
        'approved_at'      => 'datetime',
    ];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'subdomain',
            'currency_code',
            'status',
            'registration_fee',
            'kyc_document_url',
            'kyc_verified_at',
            'approved_by',
            'approved_at',
        ];
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'tenant_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}