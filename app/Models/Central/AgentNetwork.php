<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AgentNetwork extends Model
{
    use HasUuids;

    protected $connection = 'central';

    protected $fillable = [
        'agent_id',
        'parent_agent_id',
        'tier',
        'downline_count',
    ];

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function parentAgent()
    {
        return $this->belongsTo(User::class, 'parent_agent_id');
    }

    public function downlines()
    {
        return $this->hasMany(AgentNetwork::class, 'parent_agent_id', 'agent_id');
    }
}