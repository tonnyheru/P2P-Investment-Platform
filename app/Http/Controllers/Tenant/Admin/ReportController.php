<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Commission;
use App\Models\Tenant\Investment;

class ReportController extends Controller
{
    public function revenue()
    {
        $totalCommissions = Commission::where('status', 'paid')->sum('amount');
        $totalInvested    = Investment::sum('amount_tenant_currency');
        $totalLocked      = Investment::where('status', 'locked')->sum('amount_tenant_currency');

        return response()->json([
            'total_invested'    => $totalInvested,
            'total_locked'      => $totalLocked,
            'total_commissions' => $totalCommissions,
        ]);
    }

    public function investments()
    {
        return response()->json(
            Investment::with('project')->latest()->paginate(20)
        );
    }
}