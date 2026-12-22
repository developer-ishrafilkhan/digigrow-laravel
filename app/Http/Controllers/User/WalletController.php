<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\EwalletTransaction;
use App\Models\KycDetail;
use App\Models\Setting;
use App\Models\Withdrawal;
use App\Services\DepositWithdrawalService;
use App\Services\WalletService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function deposits(Request $request): View
    {
        $user = $request->user();
        $upiDeposits = Deposit::query()
            ->where('user_id', $user->user_id)
            ->where('method', 'UPI')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $usdtDeposits = Deposit::query()
            ->where('user_id', $user->user_id)
            ->where('method', 'USDT_BEP20')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        return view('user.deposits', [
            'user' => $user,
            'upiDeposits' => $upiDeposits,
            'usdtDeposits' => $usdtDeposits,
            'upiId' => Setting::getValue('upi_id', 'merchant@example'),
            'upiQrPath' => Setting::getValue('upi_qr_path', 'assets/img/deposit-upi-qr.svg'),
            'bep20Address' => Setting::getValue('bep20_address', '0x0000000000000000000000000000000000000000'),
            'bep20QrSrc' => app(\App\Services\PaymentQrService::class)->bep20QrSrc(),
            'usdtRate' => (float) Setting::getValue('usdt_inr_rate', 85),
        ]);
    }

    public function storeDeposit(Request $request, DepositWithdrawalService $service): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', 'in:UPI,USDT_BEP20'],
            'utr_no' => ['required', 'string', 'min:4', 'max:120'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $service->submitDeposit(
                $request->user()->user_id,
                $data['method'],
                $data['utr_no'],
                (float) $data['amount']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Deposit request submitted and queued for administrator verification.');
    }

    public function ewallet(Request $request): View
    {
        $user = $request->user();
        $transactions = EwalletTransaction::query()
            ->where('user_id', $user->user_id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(25);

        return view('user.e-wallet', [
            'user' => $user,
            'transactions' => $transactions,
        ]);
    }

    public function transfer(Request $request, WalletService $walletService): RedirectResponse
    {
        $data = $request->validate([
            'recipient_user_id' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string', 'max:150'],
        ]);

        try {
            $walletService->transferP2P(
                $request->user()->user_id,
                strtoupper(trim($data['recipient_user_id'])),
                (float) $data['amount'],
                $data['note'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'P2P E-Wallet transfer completed successfully!');
    }

    public function kyc(Request $request): View
    {
        $user = $request->user();
        $kyc = KycDetail::query()->where('user_id', $user->user_id)->first();

        return view('user.kyc', [
            'user' => $user,
            'kyc' => $kyc,
        ]);
    }

    public function storeKyc(Request $request, DepositWithdrawalService $service): RedirectResponse
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'min:2', 'max:120'],
            'account_holder_name' => ['required', 'string', 'min:2', 'max:120'],
            'account_number' => ['required', 'digits_between:9,18'],
            'ifsc_code' => ['required', 'string', 'min:6', 'max:20'],
            'upi_id' => ['required', 'string', 'min:4', 'max:120'],
        ]);

        $service->submitKyc($request->user()->user_id, $data);

        return back()->with('success', 'KYC bank details saved and submitted for administrator verification.');
    }

    public function withdrawal(Request $request): View
    {
        $user = $request->user();
        $kyc = KycDetail::query()->where('user_id', $user->user_id)->first();
        $withdrawals = Withdrawal::query()
            ->where('user_id', $user->user_id)
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->get();

        return view('user.withdrawal', [
            'user' => $user,
            'kyc' => $kyc,
            'withdrawals' => $withdrawals,
            'chargeRate' => (float) Setting::getValue('withdrawal_charge_percent', 5),
        ]);
    }

    public function storeWithdrawal(Request $request, DepositWithdrawalService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.DepositWithdrawalService::MIN_WITHDRAWAL],
        ], [
            'amount.min' => 'Minimum withdrawal is ₹'.number_format(DepositWithdrawalService::MIN_WITHDRAWAL).'.',
        ]);

        try {
            $service->requestWithdrawal($request->user()->user_id, (float) $data['amount']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bank withdrawal request submitted (5% service charge applied).');
    }
}
