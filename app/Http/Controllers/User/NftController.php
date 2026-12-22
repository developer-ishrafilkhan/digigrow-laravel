<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\LevelIncome;
use App\Models\NftPurchase;
use App\Models\NftSlot;
use App\Models\Setting;
use App\Services\BookingWindowService;
use App\Services\LevelIncomeService;
use App\Services\NftPurchaseService;
use App\Services\SlotMaturityService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NftController extends Controller
{
    /** Live NFT availability for the Buy NFT card's refresh button. */
    public function availability(SlotMaturityService $slotMaturityService): JsonResponse
    {
        $slotMaturityService->ensureDailySlotOpened();
        if (! is_file(\App\Support\SlotStatus::path())) {
            \App\Support\SlotStatus::publish();
        }

        $slots = NftSlot::query()->where('status', 'Open')->orderBy('slot_number')->get()
            ->map(fn (NftSlot $s) => [
                'slot' => (int) $s->slot_number,
                'code' => $s->slot_code,
                'available' => (int) $s->available_nfts,
                'total' => (int) $s->total_nfts,
            ])->values();

        return response()->json([
            'slots' => $slots,
            'display' => \App\Support\SlotStatus::display(),
            'checked_at' => now('Asia/Kolkata')->format('h:i:s A'),
        ])->header('Cache-Control', 'no-store');
    }

    /** The member's turn in the 09:00 AM buying line (see BuyQueue). */
    public function queue(Request $request): JsonResponse
    {
        abort_unless($request->hasValidSignature(false), 403);

        return response()->json(\App\Support\BuyQueue::take((string) $request->query('m')))
            ->header('Cache-Control', 'no-store');
    }

    public function buyNft(
        Request $request,
        BookingWindowService $bookingWindow,
        NftPurchaseService $purchaseService,
        SlotMaturityService $slotMaturityService
    ): View {
        $slotMaturityService->ensureDailySlotOpened();
        $user = $request->user();
        $openSlots = NftSlot::query()->where('status', 'Open')->orderBy('slot_number')->get();
        $currentSlot = $openSlots->first();
        $minBuy = (int) Setting::getValue('min_nft_per_buy', 1);
        $maxBuy = (int) Setting::getValue('max_nft_per_buy', 5);
        $totalAvailableNfts = (int) $openSlots->sum(fn ($slot) => $slot->available_nfts);
        $totalOpenSlotCapacity = (int) $openSlots->sum('total_nfts');

        return view('user.buy-nft', [
            'user' => $user,
            'openSlots' => $openSlots,
            'currentSlot' => $currentSlot,
            'window' => $bookingWindow->status(),
            'minBuy' => $minBuy,
            'maxBuy' => $maxBuy,
            'totalAvailableNfts' => $totalAvailableNfts,
            'totalOpenSlotCapacity' => $totalOpenSlotCapacity,
            'nftPrice' => (float) Setting::getValue('nft_price', 1000),
        ]);
    }

    public function storeBuyNft(
        Request $request,
        NftPurchaseService $purchaseService,
        SlotMaturityService $slotMaturityService
    ): RedirectResponse|JsonResponse {
        $slotMaturityService->ensureDailySlotOpened();
        $maxBuy = (int) Setting::getValue('max_nft_per_buy', 5);
        $minBuy = (int) Setting::getValue('min_nft_per_buy', 1);

        $data = $request->validate([
            'slot_number' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', "min:{$minBuy}", "max:{$maxBuy}"],
        ]);

        try {
            $result = $purchaseService->buy(
                $request->user()->user_id,
                (int) $data['slot_number'],
                (int) $data['quantity'],
                null,
                false,
                true
            );
        } catch (DomainException $e) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $e->getMessage()])
                : back()->with('error', $e->getMessage());
        }

        $msg = "Purchased {$data['quantity']} NFT(s) in Slot {$result['slot']->slot_code} for ₹".number_format($result['total_cost'], 2).'.';
        if (! empty($result['payouts'])) {
            $msg .= ' Slot completed and '.count($result['payouts']).' maturity payout(s) were settled automatically!';
        }

        $request->session()->flash('success', $msg);
        $request->session()->flash('nft_purchase', \App\Support\NftPurchaseReceipt::make(
            $result, (int) $data['quantity'], $request->user()->user_id, 'user.nft-history'
        ));

        // The Buy card sends JSON and then reloads, which shows the message and receipt.
        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function buyNftHistory(Request $request): View
    {
        $user = $request->user();

        $purchases = NftPurchase::query()
            ->where('user_id', $user->user_id)
            ->orderByDesc('purchased_at')
            ->orderByDesc('id')
            ->paginate(25);

        return view('user.buy-nft-history', [
            'user' => $user,
            'purchases' => $purchases,
        ]);
    }

    public function levelIncome(Request $request): View
    {
        $user = $request->user();
        $from = $request->query('from');
        $to = $request->query('to');
        $search = trim((string) $request->query('q', ''));

        $query = LevelIncome::query()
            ->where('beneficiary_user_id', $user->user_id)
            ->orderByDesc('achievement_at')
            ->orderByDesc('id');

        if ($from) {
            $query->whereDate('ist_achievement_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('ist_achievement_date', '<=', $to);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('buyer_user_id', 'like', "%{$search}%")
                    ->orWhere('buyer_name', 'like', "%{$search}%")
                    ->orWhere('slot_code', 'like', "%{$search}%");
            });
        }

        $records = $query->paginate(25)->withQueryString();
        $activeDirects = $user->activeDirectReferrals()->count();

        return view('user.level-income', [
            'user' => $user,
            'records' => $records,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'activeDirects' => $activeDirects,
            'requireDirects' => Setting::getBool('require_directs_for_levels', true),
            'rates' => LevelIncomeService::LEVEL_RATES,
            'pendingTotal' => (float) LevelIncome::query()->where('beneficiary_user_id', $user->user_id)->where('status', 'Pending')->sum('amount'),
            'lockedTotal' => (float) LevelIncome::query()->where('beneficiary_user_id', $user->user_id)->where('status', 'Locked')->sum('amount'),
            'paidTotal' => (float) LevelIncome::query()->where('beneficiary_user_id', $user->user_id)->where('status', 'Paid')->sum('amount'),
        ]);
    }
}
