<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AgentInvestor extends Model
{
    use HasUuids;

    protected $connection = 'central';
    protected $table = 'agent_investor';

    protected $fillable = [
        'agent_id',
        'investor_id',
    ];

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function investor()
    {
        return $this->belongsTo(User::class, 'investor_id');
    }
}