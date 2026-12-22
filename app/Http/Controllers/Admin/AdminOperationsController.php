<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\EwalletTransaction;
use App\Models\KycDetail;
use App\Models\NftPurchase;
use App\Models\NftRelease;
use App\Models\NftSchedule;
use App\Models\NftSlot;
use App\Models\Setting;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\BookingWindowService;
use App\Services\DepositWithdrawalService;
use App\Services\NftPurchaseService;
use App\Services\SlotMaturityService;
use App\Services\WalletService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOperationsController extends Controller
{
    public function ewallet(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $query = EwalletTransaction::query()->orderByDesc('occurred_at')->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('user_id', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('audit_note', 'like', "%{$search}%");
            });
        }

        $admin = $request->user()->fresh();
        $levelIncome = \App\Models\LevelIncome::query()->where('beneficiary_user_id', $admin->user_id);
        $levelPaid = (float) (clone $levelIncome)->where('status', 'Paid')->sum('amount');
        $levelPending = (float) (clone $levelIncome)->whereIn('status', ['Pending', 'Locked'])->sum('amount');
        $withdrawalFees = (float) Withdrawal::query()->where('status', 'Success')->sum('service_charge');

        return view('admin.e-wallet', [
            'user' => $request->user(),
            'transactions' => $query->paginate(25)->withQueryString(),
            'search' => $search,
            'totalLiability' => (float) User::query()->sum('ewallet_balance'),
            'adminIncome' => [
                'user_id' => $admin->user_id,
                'available' => (float) $admin->ewallet_balance,
                'level_paid' => $levelPaid,
                'level_pending' => $levelPending,
                'withdrawal_fees' => $withdrawalFees,
                'withdrawal_fee_count' => Withdrawal::query()->where('status', 'Success')->where('service_charge', '>', 0)->count(),
                'total' => round($levelPaid + $levelPending + $withdrawalFees, 2),
            ],
        ]);
    }

    public function adjustWallet(Request $request, WalletService $walletService): RedirectResponse
    {
        $data = $request->validate([
            'target_user_id' => ['required', 'string', 'max:30'],
            'direction' => ['required', 'in:Credit,Debit'],
            'amount' => ['required', 'numeric', 'min:1'],
            'audit_note' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $targetId = strtoupper(trim($data['target_user_id']));
        if (! User::query()->where('user_id', $targetId)->exists()) {
            return back()->with('error', "Member ID '{$targetId}' not found.");
        }

        try {
            if ($data['direction'] === 'Credit') {
                $walletService->credit($targetId, (float) $data['amount'], 'Admin Adjustment (Credit)', $data['audit_note']);
            } else {
                $walletService->debit($targetId, (float) $data['amount'], 'Admin Adjustment (Debit)', $data['audit_note']);
            }
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$data['direction']} of ₹".number_format((float) $data['amount'], 2)." applied to {$targetId}.");
    }

    public function deposits(Request $request): View
    {
        $statusFilter = $request->query('status');
        $query = Deposit::query()->orderByRaw("CASE WHEN status = 'Pending' THEN 0 ELSE 1 END")->orderByDesc('submitted_at')->orderByDesc('id');

        if ($statusFilter && in_array($statusFilter, ['Pending', 'Success', 'Rejected'], true)) {
            $query->where('status', $statusFilter);
        }

        return view('admin.deposits', [
            'user' => $request->user(),
            'deposits' => $query->paginate(25)->withQueryString(),
            'statusFilter' => $statusFilter,
            'pendingCount' => Deposit::query()->where('status', 'Pending')->count(),
            'approvedTotal' => (float) Deposit::query()->where('status', 'Success')->sum('inr_equivalent'),
            'upiId' => Setting::getValue('upi_id', 'merchant@example'),
            'upiQrPath' => Setting::getValue('upi_qr_path', 'assets/img/deposit-upi-qr.svg'),
            'bep20Address' => Setting::getValue('bep20_address', '0x0000000000000000000000000000000000000000'),
            'bep20QrSrc' => app(\App\Services\PaymentQrService::class)->bep20QrSrc(),
            'bep20QrUploaded' => app(\App\Services\PaymentQrService::class)->isUploadedFile((string) Setting::getValue('bep20_qr_path', '')),
        ]);
    }

    /**
     * Payment details members see on their Deposits page: UPI ID + UPI QR,
     * USDT (BEP-20) address + USDT QR scanner image.
     */
    public function updatePaymentDetails(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'upi_id' => ['required', 'string', 'max:120'],
            'bep20_address' => ['required', 'string', 'regex:/^0x[a-fA-F0-9]{40}$/'],
            'upi_qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'bep20_qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'bep20_qr_auto' => ['nullable', 'boolean'],
        ], [
            'bep20_address.regex' => 'The USDT (BEP-20) address must start with 0x followed by 40 letters/numbers.',
            'upi_qr.max' => 'The UPI QR image must be 5 MB or smaller.',
            'bep20_qr.max' => 'The USDT QR image must be 5 MB or smaller.',
        ]);

        $newAddress = trim($data['bep20_address']);
        $addressChanged = strcasecmp($newAddress, (string) Setting::getValue('bep20_address', '')) !== 0;

        // Without a new upload, switch the USDT QR back to the one generated from the address
        // when asked, or when the address changed (an old uploaded image would point elsewhere).
        if (! $request->hasFile('bep20_qr') && ($request->boolean('bep20_qr_auto') || $addressChanged)) {
            $old = (string) Setting::getValue('bep20_qr_path', '');
            Setting::setValue('bep20_qr_path', '');
            $this->deleteUploadedQr($old);
        }

        try {
            foreach (['upi_qr' => 'upi', 'bep20_qr' => 'bep20'] as $field => $prefix) {
                if ($request->hasFile($field)) {
                    $settingKey = $prefix.'_qr_path';
                    $old = (string) Setting::getValue($settingKey, '');
                    Setting::setValue($settingKey, $this->storeQrImage($request->file($field), $prefix));
                    $this->deleteUploadedQr($old);
                }
            }
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Setting::setValue('upi_id', trim($data['upi_id']));
        Setting::setValue('bep20_address', $newAddress);

        return back()->with('success', 'Payment details updated. Members now see the new UPI / USDT details on their Deposits page.');
    }

    /** Saves a QR image as PNG under public/uploads/payment-qr, max 900px, and returns its public path. */
    private function storeQrImage(\Illuminate\Http\UploadedFile $file, string $prefix): string
    {
        $img = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $img) {
            throw new DomainException('That file could not be read as an image. Please upload a JPG, PNG or WEBP QR code.');
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $max = 900;
        if ($w > $max || $h > $max) {
            $scale = min($max / $w, $max / $h);
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        } else {
            imagesavealpha($img, true);
        }

        $dir = public_path('uploads/payment-qr');
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new DomainException('Could not create the upload folder on the server.');
        }

        $name = $prefix.'-qr-'.now()->format('YmdHis').'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)).'.png';
        if (! imagepng($img, $dir.DIRECTORY_SEPARATOR.$name, 9)) {
            imagedestroy($img);
            throw new DomainException('Could not save the QR image on the server.');
        }
        imagedestroy($img);

        return 'uploads/payment-qr/'.$name;
    }

    /** Removes a previously uploaded QR (never the built-in images in assets/). */
    private function deleteUploadedQr(string $path): void
    {
        if (str_starts_with($path, 'uploads/payment-qr/') && ! str_contains($path, '..')) {
            $full = public_path($path);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }

    public function reviewDeposit(Request $request, Deposit $deposit, DepositWithdrawalService $service): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'admin_remark' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $service->reviewDeposit($deposit->id, $data['decision'], $request->user()->user_id, $data['admin_remark'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Deposit #{$deposit->id} ({$deposit->utr_no}) marked as ".($data['decision'] === 'approve' ? 'Success & credited' : 'Rejected').'.');
    }

    public function kyc(Request $request): View
    {
        $kycs = KycDetail::query()
            ->orderByRaw("CASE WHEN status = 'Pending' THEN 0 ELSE 1 END")
            ->orderByDesc('submitted_at')
            ->paginate(25);

        return view('admin.kyc', [
            'user' => $request->user(),
            'kycs' => $kycs,
            'pendingCount' => KycDetail::query()->where('status', 'Pending')->count(),
        ]);
    }

    public function reviewKyc(Request $request, KycDetail $kyc, DepositWithdrawalService $service): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'admin_remark' => ['nullable', 'string', 'max:255'],
        ]);

        $service->reviewKyc($kyc->id, $data['decision'], $request->user()->user_id, $data['admin_remark'] ?? null);

        return back()->with('success', "KYC for {$kyc->user_name} ({$kyc->user_id}) updated.");
    }

    public function withdrawals(Request $request): View
    {
        $withdrawals = Withdrawal::query()
            ->orderByRaw("CASE WHEN status = 'Pending' THEN 0 ELSE 1 END")
            ->orderByDesc('requested_at')
            ->paginate(25);

        return view('admin.withdrawals', [
            'user' => $request->user(),
            'withdrawals' => $withdrawals,
            'pendingCount' => Withdrawal::query()->where('status', 'Pending')->count(),
            'totalNetSettled' => (float) Withdrawal::query()->where('status', 'Success')->sum('net_amount'),
        ]);
    }

    public function reviewWithdrawal(Request $request, Withdrawal $withdrawal, DepositWithdrawalService $service): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'admin_remark' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $service->reviewWithdrawal($withdrawal->id, $data['decision'], $request->user()->user_id, $data['admin_remark'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Withdrawal #{$withdrawal->id} ".($data['decision'] === 'approve' ? 'approved' : 'rejected & refunded').'.');
    }

    public function releaseNft(Request $request, SlotMaturityService $slotMaturityService): View
    {
        $slotMaturityService->ensureDailySlotOpened();
        $slots = NftSlot::query()->orderByDesc('slot_number')->get();
        $releases = NftRelease::query()->orderByDesc('released_at')->limit(20)->get();
        $schedules = NftSchedule::query()->orderBy('slot_number')->paginate(30);
        $nextSlotNumber = ((int) (NftSlot::query()->max('slot_number') ?? 0)) + 1;

        return view('admin.release-nft', [
            'user' => $request->user(),
            'slots' => $slots,
            'releases' => $releases,
            'schedules' => $schedules,
            'nextSlotNumber' => $nextSlotNumber,
            'nextSlotCapacity' => $slotMaturityService->scheduledCapacityForSlot($nextSlotNumber),
            'nftPrice' => (float) Setting::getValue('nft_price', 1000),
            'autoRelease' => Setting::getBool('auto_release_next_slot', true),
        ]);
    }

    public function storeReleaseNft(Request $request, SlotMaturityService $slotMaturityService): RedirectResponse
    {
        $data = $request->validate([
            'slots_count' => ['required', 'integer', 'min:1', 'max:20'],
            'mode' => ['required', 'in:manual,auto'],
        ]);

        try {
            $created = $slotMaturityService->releaseSlots(
                (int) $data['slots_count'],
                $data['mode'],
                $request->user()->user_id
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Released '.$created->count().' new NFT slot(s): '.$created->pluck('slot_code')->implode(', ').'.');
    }

    public function manageNft(Request $request, BookingWindowService $bookingWindow): View
    {
        return view('admin.manage-nft', [
            'user' => $request->user(),
            'window' => $bookingWindow->status(),
            'maxNftPerBuy' => (int) Setting::getValue('max_nft_per_buy', 5),
            'minNftPerBuy' => (int) Setting::getValue('min_nft_per_buy', 1),
            'nftPrice' => (float) Setting::getValue('nft_price', 1000),
            'requireDirects' => Setting::getBool('require_directs_for_levels', true),
            'enableRollover' => Setting::getBool('enable_level_income_rollover', true),
            'autoRelease' => Setting::getBool('auto_release_next_slot', true),
            'upiId' => Setting::getValue('upi_id', 'merchant@example'),
        ]);
    }

    public function updateManageNft(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'min_nft_per_buy' => ['required', 'integer', 'min:1', 'max:5'],
            'max_nft_per_buy' => ['required', 'integer', 'min:1', 'max:10'],
            'nft_price' => ['required', 'numeric', 'min:100'],
            'upi_id' => ['required', 'string', 'max:120'],
        ]);

        Setting::setValue('min_nft_per_buy', $data['min_nft_per_buy']);
        Setting::setValue('max_nft_per_buy', max($data['min_nft_per_buy'], $data['max_nft_per_buy']));
        Setting::setValue('nft_price', $data['nft_price']);
        Setting::setValue('upi_id', trim($data['upi_id']));
        Setting::setValue('require_directs_for_levels', $request->boolean('require_directs_for_levels'));
        Setting::setValue('enable_level_income_rollover', $request->boolean('enable_level_income_rollover'));
        Setting::setValue('auto_release_next_slot', $request->boolean('auto_release_next_slot'));

        return back()->with('success', 'NFT settings and platform rules saved.');
    }

    public function syncTimer(BookingWindowService $bookingWindow): RedirectResponse
    {
        $bookingWindow->syncTimer();

        return back()->with('success', '09:00 AM IST NFT opening countdown synced across the platform.');
    }

    public function buyNft(Request $request, BookingWindowService $bookingWindow, SlotMaturityService $slotMaturityService): View
    {
        $slotMaturityService->ensureDailySlotOpened();
        $openSlots = NftSlot::query()->where('status', 'Open')->orderBy('slot_number')->get();

        return view('admin.buy-nft', [
            'user' => $request->user(),
            'openSlots' => $openSlots,
            'currentSlot' => $openSlots->first(),
            'window' => $bookingWindow->status(),
            'minBuy' => (int) Setting::getValue('min_nft_per_buy', 1),
            'maxBuy' => (int) Setting::getValue('max_nft_per_buy', 5),
            'nftPrice' => (float) Setting::getValue('nft_price', 1000),
        ]);
    }

    public function storeBuyNft(Request $request, NftPurchaseService $purchaseService): RedirectResponse
    {
        $data = $request->validate([
            'slot_number' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        try {
            $result = $purchaseService->buy(
                $request->user()->user_id,
                (int) $data['slot_number'],
                (int) $data['quantity'],
                null,
                true
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Purchased {$data['quantity']} NFT(s) in Slot {$result['slot']->slot_code}.")
            ->with('nft_purchase', \App\Support\NftPurchaseReceipt::make(
                $result, (int) $data['quantity'], $request->user()->user_id, 'admin.nft-history'
            ));
    }

    public function buyNftHistory(Request $request): View
    {
        $slotFilter = $request->query('slot');
        $search = trim((string) $request->query('q', ''));

        $query = NftPurchase::query()->orderByDesc('purchased_at')->orderByDesc('id');
        if ($slotFilter && is_numeric($slotFilter)) {
            $query->where('slot_number', (int) $slotFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('user_id', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%");
            });
        }

        return view('admin.buy-nft-history', [
            'user' => $request->user(),
            'purchases' => $query->paginate(25)->withQueryString(),
            'slotFilter' => $slotFilter,
            'search' => $search,
        ]);
    }
}
