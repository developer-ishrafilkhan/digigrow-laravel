<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\KycDetail;
use App\Models\Setting;
use App\Models\User;
use App\Models\Withdrawal;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class DepositWithdrawalService
{
    /** Smallest wallet withdrawal a member can request (₹). */
    public const MIN_WITHDRAWAL = 1000;

    public function __construct(private readonly WalletService $walletService)
    {
    }

    public function submitDeposit(string $userId, string $method, string $utrOrTxid, float $amount): Deposit
    {
        if ($amount <= 0) {
            throw new DomainException('Deposit amount must be greater than zero.');
        }

        $cleanRef = trim($utrOrTxid);
        if (Deposit::query()->where('method', $method)->where('utr_no', $cleanRef)->exists()) {
            throw new DomainException('This UTR / TxID has already been submitted.');
        }

        $user = User::query()->where('user_id', $userId)->firstOrFail();
        $usdtRate = (float) Setting::getValue('usdt_inr_rate', 85);
        $currency = $method === 'USDT_BEP20' ? 'USD' : 'INR';
        $inrEquivalent = $method === 'USDT_BEP20'
            ? round($amount * $usdtRate, 2)
            : round($amount, 2);

        return Deposit::query()->create([
            'user_id' => $user->user_id,
            'user_name' => $user->user_name,
            'method' => $method,
            'utr_no' => $cleanRef,
            'amount' => round($amount, 2),
            'currency' => $currency,
            'inr_equivalent' => $inrEquivalent,
            'status' => 'Pending',
            'remark' => 'Deposit',
            'submitted_at' => Carbon::now('Asia/Kolkata'),
        ]);
    }

    public function reviewDeposit(int $depositId, string $decision, string $adminUserId, ?string $remark = null): Deposit
    {
        return DB::transaction(function () use ($depositId, $decision, $adminUserId, $remark) {
            $deposit = Deposit::query()->lockForUpdate()->findOrFail($depositId);
            if ($deposit->status !== 'Pending') {
                throw new DomainException('This deposit has already been reviewed.');
            }

            $now = Carbon::now('Asia/Kolkata');

            if ($decision === 'approve') {
                $deposit->status = 'Success';
                $deposit->admin_remark = trim((string) ($remark ?: 'Approved & credited'));
                $deposit->reviewed_by = $adminUserId;
                $deposit->reviewed_at = $now;
                $deposit->save();

                $this->walletService->credit(
                    $deposit->user_id,
                    (float) $deposit->inr_equivalent,
                    'Deposit Credited',
                    "{$deposit->method} Ref: {$deposit->utr_no}",
                    null,
                    null,
                    'Recorded',
                    $now
                );
            } else {
                $deposit->status = 'Rejected';
                $deposit->admin_remark = trim((string) ($remark ?: 'Rejected by Admin'));
                $deposit->reviewed_by = $adminUserId;
                $deposit->reviewed_at = $now;
                $deposit->save();
            }

            return $deposit;
        });
    }

    public function submitKyc(string $userId, array $data): KycDetail
    {
        $user = User::query()->where('user_id', $userId)->firstOrFail();

        return KycDetail::query()->updateOrCreate(
            ['user_id' => $user->user_id],
            [
                'user_name' => $user->user_name,
                'email' => $user->email,
                'bank_name' => trim($data['bank_name']),
                'account_holder_name' => trim($data['account_holder_name']),
                'account_number' => trim($data['account_number']),
                'ifsc_code' => strtoupper(trim($data['ifsc_code'])),
                'upi_id' => trim($data['upi_id']),
                'status' => 'Pending',
                'admin_remark' => null,
                'verified_by' => null,
                'submitted_at' => Carbon::now('Asia/Kolkata'),
                'verified_at' => null,
            ]
        );
    }

    public function reviewKyc(int $kycId, string $decision, string $adminUserId, ?string $remark = null): KycDetail
    {
        $kyc = KycDetail::query()->findOrFail($kycId);
        $now = Carbon::now('Asia/Kolkata');

        $kyc->update([
            'status' => $decision === 'approve' ? 'Success' : 'Rejected',
            'admin_remark' => trim((string) ($remark ?: ($decision === 'approve' ? 'Verified' : 'Rejected by Admin'))),
            'verified_by' => $adminUserId,
            'verified_at' => $now,
        ]);

        return $kyc;
    }

    public function requestWithdrawal(string $userId, float $amount): Withdrawal
    {
        if ($amount < self::MIN_WITHDRAWAL) {
            throw new DomainException('Minimum withdrawal is ₹'.number_format(self::MIN_WITHDRAWAL).'.');
        }

        return DB::transaction(function () use ($userId, $amount) {
            $user = User::query()->where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $kyc = KycDetail::query()->where('user_id', $user->user_id)->first();

            if (! $kyc || $kyc->status !== 'Success') {
                throw new DomainException('Verified KYC bank details are required before requesting a withdrawal.');
            }

            $chargeRate = (float) Setting::getValue('withdrawal_charge_percent', 5);
            $serviceCharge = round($amount * ($chargeRate / 100), 2);
            $netAmount = round($amount - $serviceCharge, 2);
            $now = Carbon::now('Asia/Kolkata');

            // Deduct full requested amount from E-Wallet immediately (refunded if rejected)
            $this->walletService->debit(
                $user->user_id,
                $amount,
                'Bank Withdrawal Request',
                "Gross ₹".number_format($amount, 2)." (5% fee ₹".number_format($serviceCharge, 2).", Net ₹".number_format($netAmount, 2).")",
                null,
                null,
                'Recorded',
                $now
            );

            return Withdrawal::query()->create([
                'user_id' => $user->user_id,
                'member_name' => $user->user_name,
                'amount' => round($amount, 2),
                'service_charge_rate' => $chargeRate,
                'service_charge' => $serviceCharge,
                'net_amount' => $netAmount,
                'kyc_snapshot' => [
                    'bank_name' => $kyc->bank_name,
                    'account_holder_name' => $kyc->account_holder_name,
                    'account_number' => $kyc->account_number,
                    'ifsc_code' => $kyc->ifsc_code,
                    'upi_id' => $kyc->upi_id,
                ],
                'status' => 'Pending',
                'requested_at' => $now,
            ]);
        });
    }

    public function reviewWithdrawal(int $withdrawalId, string $decision, string $adminUserId, ?string $remark = null): Withdrawal
    {
        return DB::transaction(function () use ($withdrawalId, $decision, $adminUserId, $remark) {
            $withdrawal = Withdrawal::query()->lockForUpdate()->findOrFail($withdrawalId);
            if ($withdrawal->status !== 'Pending') {
                throw new DomainException('This withdrawal request has already been processed.');
            }

            $now = Carbon::now('Asia/Kolkata');

            if ($decision === 'approve') {
                $withdrawal->status = 'Success';
                $withdrawal->admin_remark = trim((string) ($remark ?: 'Settled to bank'));
                $withdrawal->reviewed_by = $adminUserId;
                $withdrawal->reviewed_at = $now;
                $withdrawal->save();
            } else {
                $withdrawal->status = 'Rejected';
                $withdrawal->admin_remark = trim((string) ($remark ?: 'Rejected & refunded'));
                $withdrawal->reviewed_by = $adminUserId;
                $withdrawal->reviewed_at = $now;
                $withdrawal->save();

                $this->walletService->credit(
                    $withdrawal->user_id,
                    (float) $withdrawal->amount,
                    'Withdrawal Refund',
                    "Refund for rejected withdrawal #{$withdrawal->id}",
                    null,
                    null,
                    'Recorded',
                    $now
                );
            }

            return $withdrawal;
        });
    }
}
