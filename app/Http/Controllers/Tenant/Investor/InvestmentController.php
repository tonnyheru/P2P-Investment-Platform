<?php

namespace App\Http\Controllers\Tenant\Investor;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvestmentRequest;
use App\Models\Tenant\Investment;
use App\Services\InvestmentService;

class InvestmentController extends Controller
{
    public function __construct(private InvestmentService $investmentService) {}

    public function store(StoreInvestmentRequest $request, string $projectId)
    {
        $investment = $this->investmentService->invest(
            projectId:          $projectId,
            investorId:         $request->user()->id,
            amountHomeCurrency: (string) $request->input('amount'),
        );

        return response()->json([
            'message'    => 'Investment successful. Your funds are now locked.',
            'investment' => $investment,
        ], 201);
    }

    public function index(StoreInvestmentRequest $request)
    {
        // Tampilkan investasi milik investor ini di tenant ini
        return response()->json(
            Investment::where('investor_id', $request->user()->id)
                ->with('project')
                ->latest()
                ->paginate(20)
        );
    }

    public function show(string $id)
    {
        return response()->json(Investment::with('project')->findOrFail($id));
    }
}