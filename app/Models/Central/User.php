<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasUuids, Notifiable;

    protected $connection = 'central';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'home_currency',
        'country_code',
        'status',
        'referral_code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    // Relasi ke wallet
    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    // Relasi ke tenant (sebagai admin/issuer)
    public function tenants()
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    // Relasi agent network
    public function agentNetwork()
    {
        return $this->hasOne(AgentNetwork::class, 'agent_id');
    }

    // Investor yang direkrut agent ini
    public function recruitedInvestors()
    {
        return $this->hasMany(AgentInvestor::class, 'agent_id');
    }

    // Agent yang merekrut investor ini
    public function recruitedBy()
    {
        return $this->hasOne(AgentInvestor::class, 'investor_id');
    }

    // Referral yang dibuat user ini
    public function referrals()
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    // Referral yang dipakai user ini saat daftar
    public function usedReferral()
    {
        return $this->hasOne(Referral::class, 'referred_user_id');
    }

    public function isAgent(): bool     { return $this->role === 'agent'; }
    public function isInvestor(): bool  { return $this->role === 'investor'; }
    public function isIssuer(): bool    { return $this->role === 'issuer'; }
    public function isAdmin(): bool     { return $this->role === 'admin'; }
}