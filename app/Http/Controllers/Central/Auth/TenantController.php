<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Tenant;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index()
    {
        return response()->json(Tenant::latest()->paginate(20));
    }

    public function approve(Request $request, string $id)
    {
        $tenant = Tenant::findOrFail($id);

        $tenant->update([
            'status'      => 'active',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return response()->json(['message' => 'Tenant approved.', 'tenant' => $tenant]);
    }

    public function suspend(string $id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->update(['status' => 'suspended']);

        return response()->json(['message' => 'Tenant suspended.']);
    }
}