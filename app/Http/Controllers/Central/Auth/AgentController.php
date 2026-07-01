<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\AgentNetwork;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    public function network(Request $request)
    {
        $network = AgentNetwork::where('agent_id', $request->user()->id)->first();

        return response()->json([
            'tier'           => $network?->tier ?? 'bronze',
            'downline_count' => $network?->downline_count ?? 0,
            'parent_agent'   => $network?->parentAgent,
        ]);
    }

    public function downlines(Request $request)
    {
        $network = AgentNetwork::where('agent_id', $request->user()->id)->first();

        if (! $network) {
            return response()->json(['downlines' => []]);
        }

        $downlines = AgentNetwork::where('parent_agent_id', $request->user()->id)
            ->with('agent')
            ->paginate(20);

        return response()->json($downlines);
    }

    public function commissions(Request $request)
    {
        return response()->json([
            'message' => 'Commission history per tenant available via tenant subdomain.',
        ]);
    }
}