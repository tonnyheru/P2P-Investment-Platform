<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AgentCommissionRate extends Model
{
    use HasUuids;

    protected $fillable = [
        'tier',
        'direct_rate',
        'override_rate',
        'updated_by',
    ];

    protected $casts = [
        'direct_rate'   => 'decimal:4',
        'override_rate' => 'decimal:4',
    ];
}