<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\User;
use App\Models\Tenant\TopupRequest;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TopupController extends Controller
{
    public function __construct(private WalletService $walletService) {}

    public function index()
    {
        return response()->json(TopupRequest::latest()->paginate(20));
    }

    public function approve(Request $request, string $id)
    {
        $topup = TopupRequest::findOrFail($id);

        if (! $topup->isPending()) {
            return response()->json(['message' => 'Topup request is not pending.'], 422);
        }

        DB::transaction(function () use ($topup, $request) {
            // Ambil investor dari central DB
            $investor = User::findOrFail($topup->user_id);

            // Kredit wallet investor
            $this->walletService->credit(
                wallet:        $investor->wallet,
                amount:        (string) $topup->amount,
                type:          'topup',
                referenceType: 'topup_request',
                referenceId:   $topup->id,
                note:          'Top up approved by admin.',
            );

            $topup->update([
                'status'      => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Topup approved and wallet credited.']);
    }

    public function reject(Request $request, string $id)
    {
        $topup = TopupRequest::findOrFail($id);

        if (! $topup->isPending()) {
            return response()->json(['message' => 'Topup request is not pending.'], 422);
        }

        $data = $request->validate([
            'reason' => ['required', 'string'],
        ]);

        $topup->update([
            'status'           => 'rejected',
            'rejection_reason' => $data['reason'],
        ]);

        return response()->json(['message' => 'Topup rejected.']);
    }

    // Investor submit topup
    public function store(Request $request)
    {
        $data = $request->validate([
            'amount'    => ['required', 'numeric', 'min:0.01'],
            'proof_url' => ['required', 'url'],
        ]);

        $topup = TopupRequest::create([
            'user_id'       => $request->user()->id,
            'amount'        => $data['amount'],
            'currency_code' => $request->user()->home_currency,
            'proof_url'     => $data['proof_url'],
            'status'        => 'pending',
        ]);

        return response()->json(['message' => 'Topup request submitted.', 'topup' => $topup], 201);
    }

    public function history(Request $request)
    {
        return response()->json(
            TopupRequest::where('user_id', $request->user()->id)->latest()->paginate(20)
        );
    }
}