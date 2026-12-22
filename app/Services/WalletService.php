<?php

namespace App\Services;

use App\Models\EwalletTransaction;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function credit(
        string $userId,
        float $amount,
        string $type,
        ?string $auditNote = null,
        ?string $counterpartyId = null,
        ?string $counterpartyName = null,
        string $status = 'Recorded',
        ?CarbonInterface $occurredAt = null
    ): EwalletTransaction {
        if ($amount <= 0) {
            throw new DomainException('Credit amount must be greater than zero.');
        }

        return DB::transaction(function () use (
            $userId,
            $amount,
            $type,
            $auditNote,
            $counterpartyId,
            $counterpartyName,
            $status,
            $occurredAt
        ) {
            $user = User::query()->where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $newBalance = round((float) $user->ewallet_balance + $amount, 2);
            $user->ewallet_balance = $newBalance;
            $user->save();

            return EwalletTransaction::query()->create([
                'user_id' => $user->user_id,
                'user_name' => $user->user_name,
                'counterparty_user_id' => $counterpartyId,
                'counterparty_name' => $counterpartyName,
                'direction' => 'Credit',
                'type' => $type,
                'amount' => round($amount, 2),
                'balance_after' => $newBalance,
                'audit_note' => $auditNote,
                'status' => $status,
                'occurred_at' => $occurredAt ?? Carbon::now('Asia/Kolkata'),
            ]);
        });
    }

    public function debit(
        string $userId,
        float $amount,
        string $type,
        ?string $auditNote = null,
        ?string $counterpartyId = null,
        ?string $counterpartyName = null,
        string $status = 'Recorded',
        ?CarbonInterface $occurredAt = null
    ): EwalletTransaction {
        if ($amount <= 0) {
            throw new DomainException('Debit amount must be greater than zero.');
        }

        return DB::transaction(function () use (
            $userId,
            $amount,
            $type,
            $auditNote,
            $counterpartyId,
            $counterpartyName,
            $status,
            $occurredAt
        ) {
            $user = User::query()->where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $current = (float) $user->ewallet_balance;
            if ($current + 0.0001 < $amount) {
                throw new DomainException("Insufficient E-Wallet balance. Available: ₹".number_format($current, 2));
            }

            $newBalance = round($current - $amount, 2);
            $user->ewallet_balance = $newBalance;
            $user->save();

            return EwalletTransaction::query()->create([
                'user_id' => $user->user_id,
                'user_name' => $user->user_name,
                'counterparty_user_id' => $counterpartyId,
                'counterparty_name' => $counterpartyName,
                'direction' => 'Debit',
                'type' => $type,
                'amount' => round($amount, 2),
                'balance_after' => $newBalance,
                'audit_note' => $auditNote,
                'status' => $status,
                'occurred_at' => $occurredAt ?? Carbon::now('Asia/Kolkata'),
            ]);
        });
    }

    public function transferP2P(string $senderUserId, string $recipientUserId, float $amount, ?string $note = null): array
    {
        if ($senderUserId === $recipientUserId) {
            throw new DomainException('You cannot transfer funds to your own DigiGrow ID.');
        }
        if ($amount <= 0) {
            throw new DomainException('Transfer amount must be greater than zero.');
        }

        return DB::transaction(function () use ($senderUserId, $recipientUserId, $amount, $note) {
            // Lock in deterministic order to eliminate deadlock potential
            $ids = [$senderUserId, $recipientUserId];
            sort($ids);
            $locked = User::query()->whereIn('user_id', $ids)->lockForUpdate()->get()->keyBy('user_id');

            $sender = $locked->get($senderUserId);
            $recipient = $locked->get($recipientUserId);

            if (! $sender || ! $recipient) {
                throw new DomainException('Recipient DigiGrow ID not found.');
            }
            if ((float) $sender->ewallet_balance + 0.0001 < $amount) {
                throw new DomainException('Insufficient E-Wallet balance for P2P transfer.');
            }

            $now = Carbon::now('Asia/Kolkata');
            $cleanNote = trim((string) $note);

            $senderAfter = round((float) $sender->ewallet_balance - $amount, 2);
            $recipientAfter = round((float) $recipient->ewallet_balance + $amount, 2);

            $sender->update(['ewallet_balance' => $senderAfter]);
            $recipient->update(['ewallet_balance' => $recipientAfter]);

            $debitNote = "DigiGrow ID {$recipient->user_id}".($cleanNote !== '' ? " · {$cleanNote}" : '');
            $creditNote = "DigiGrow ID {$sender->user_id}".($cleanNote !== '' ? " · {$cleanNote}" : '');

            $debitTx = EwalletTransaction::query()->create([
                'user_id' => $sender->user_id,
                'user_name' => $sender->user_name,
                'counterparty_user_id' => $recipient->user_id,
                'counterparty_name' => $recipient->user_name,
                'direction' => 'Debit',
                'type' => 'Transfer sent',
                'amount' => round($amount, 2),
                'balance_after' => $senderAfter,
                'audit_note' => $debitNote,
                'status' => 'Recorded',
                'occurred_at' => $now,
            ]);

            $creditTx = EwalletTransaction::query()->create([
                'user_id' => $recipient->user_id,
                'user_name' => $recipient->user_name,
                'counterparty_user_id' => $sender->user_id,
                'counterparty_name' => $sender->user_name,
                'direction' => 'Credit',
                'type' => 'Transfer received',
                'amount' => round($amount, 2),
                'balance_after' => $recipientAfter,
                'audit_note' => $creditNote,
                'status' => 'Recorded',
                'occurred_at' => $now,
            ]);

            return [$debitTx, $creditTx];
        });
    }
}
