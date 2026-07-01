<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request)
    {
        $wallet = $request->user()->wallet;

        return response()->json([
            'wallet' => $wallet,
        ]);
    }

    public function transactions(Request $request)
    {
        $transactions = $request->user()->wallet->transactions()->latest()->paginate(20);

        return response()->json($transactions);
    }

    public function withdraw(Request $request)
    {
        $data = $request->validate([
            'amount'          => ['required', 'numeric', 'min:0.01'],
            'bank_name'       => ['required', 'string'],
            'account_number'  => ['required', 'string'],
            'account_name'    => ['required', 'string'],
        ]);

        $wallet = $request->user()->wallet;

        if (bccomp((string) $wallet->balance, (string) $data['amount'], 8) < 0) {
            return response()->json(['message' => 'Insufficient balance.'], 422);
        }

        app(\App\Services\WalletService::class)->debit(
            wallet: $wallet,
            amount: (string) $data['amount'],
            type:   'withdrawal',
            note:   "Withdrawal to {$data['bank_name']} - {$data['account_number']}",
        );

        return response()->json(['message' => 'Withdrawal request submitted.']);
    }
}