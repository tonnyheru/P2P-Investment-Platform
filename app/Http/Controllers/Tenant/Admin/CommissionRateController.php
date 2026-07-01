<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\AgentCommissionRate;
use Illuminate\Http\Request;

class CommissionRateController extends Controller
{
    public function index()
    {
        return response()->json(AgentCommissionRate::all());
    }

    public function update(Request $request, string $tier)
    {
        $data = $request->validate([
            'direct_rate'   => ['required', 'numeric', 'min:0', 'max:1'],
            'override_rate' => ['required', 'numeric', 'min:0', 'max:1'],
        ]);

        $rate = AgentCommissionRate::where('tier', $tier)->firstOrFail();
        $rate->update([
            'direct_rate'   => $data['direct_rate'],
            'override_rate' => $data['override_rate'],
            'updated_by'    => $request->user()->id,
        ]);

        return response()->json(['message' => 'Commission rate updated.', 'rate' => $rate]);
    }
}