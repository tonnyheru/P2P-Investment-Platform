<?php

namespace App\Services;

use App\Models\Central\Wallet;
use App\Models\Central\WalletTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WalletService
{
    /**
     * Tambah saldo wallet (top-up atau return investasi).
     */
    public function credit(
        Wallet $wallet,
        string $amount,
        string $type,
        string $referenceType = null,
        string $referenceId   = null,
        string $note          = null,
    ): WalletTransaction {
        return DB::transaction(function () use ($wallet, $amount, $type, $referenceType, $referenceId, $note) {
            $wallet->lockForUpdate()->find($wallet->id);
            $wallet->balance = bcadd((string) $wallet->balance, $amount, 8);
            $wallet->save();

            return WalletTransaction::create([
                'wallet_id'      => $wallet->id,
                'type'           => $type,
                'amount'         => $amount,
                'currency_code'  => $wallet->currency_code,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'note'           => $note,
            ]);
        });
    }

    /**
     * Kurangi saldo wallet (invest atau withdrawal).
     */
    public function debit(
        Wallet $wallet,
        string $amount,
        string $type,
        string $referenceType = null,
        string $referenceId   = null,
        string $note          = null,
    ): WalletTransaction {
        return DB::transaction(function () use ($wallet, $amount, $type, $referenceType, $referenceId, $note) {
            $wallet->lockForUpdate()->find($wallet->id);

            if (bccomp((string) $wallet->balance, $amount, 8) < 0) {
                throw new RuntimeException('Saldo tidak mencukupi.');
            }

            $wallet->balance = bcsub((string) $wallet->balance, $amount, 8);
            $wallet->save();

            return WalletTransaction::create([
                'wallet_id'      => $wallet->id,
                'type'           => $type,
                'amount'         => '-' . $amount,
                'currency_code'  => $wallet->currency_code,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'note'           => $note,
            ]);
        });
    }
}