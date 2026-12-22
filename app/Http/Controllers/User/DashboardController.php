<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\EwalletTransaction;
use App\Models\LevelIncome;
use App\Models\MaturityAllocation;
use App\Models\MaturityPayout;
use App\Models\NftPurchase;
use App\Models\NftSlot;
use App\Models\RewardMilestone;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserUplineLevel;
use App\Services\BookingWindowService;
use App\Services\RewardService;
use App\Services\SlotMaturityService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function overview(Request $request, BookingWindowService $bookingWindow, SlotMaturityService $slotMaturityService): View
    {
        $slotMaturityService->ensureDailySlotOpened();
        $user = $request->user();
        $totalTeam = UserUplineLevel::query()->where('ancestor_user_id', $user->user_id)->count();
        $activeTeam = UserUplineLevel::query()->where('ancestor_user_id', $user->user_id)->where('status', 'Active')->count();

        $selfBonus = (float) MaturityPayout::query()->where('user_id', $user->user_id)->sum('self_bonus_amount');
        $levelIncome = (float) $user->level_income_total;
        $rewards = (float) $user->rewards_total;
        $totalEarning = round($selfBonus + $levelIncome + $rewards, 2);

        $openSlots = NftSlot::query()->where('status', 'Open')->orderBy('slot_number')->get();
        $openSlot = $openSlots->first();
        $minBuy = (int) Setting::getValue('min_nft_per_buy', 1);
        $maxBuy = (int) Setting::getValue('max_nft_per_buy', 5);
        $recentPurchases = NftPurchase::query()
            ->where('user_id', $user->user_id)
            ->orderByDesc('purchased_at')
            ->limit(5)
            ->get();

        return view('user.overview', [
            'user' => $user,
            'totalTeam' => $totalTeam,
            'activeTeam' => $activeTeam,
            'totalEarning' => $totalEarning,
            'selfBonus' => $selfBonus,
            'levelIncome' => $levelIncome,
            'rewards' => $rewards,
            'openSlot' => $openSlot,
            'openSlots' => $openSlots,
            'minBuy' => $minBuy,
            'maxBuy' => $maxBuy,
            'window' => $bookingWindow->status(),
            'recentPurchases' => $recentPurchases,
            'recentBookings' => $this->recentBookings($user->user_id, 1),
            'nftPrice' => (float) Setting::getValue('nft_price', 1000),
            'referralUrl' => route('register', ['ref' => $user->user_id]),
        ]);
    }

    /**
     * Latest bookings for the dashboard: one row per booking (NFTs bought
     * together share slot + purchase time), newest first.
     */
    private function recentBookings(string $userId, int $limit = 10)
    {
        return NftPurchase::query()
            ->where('user_id', $userId)
            ->selectRaw("slot_code, purchased_at, SUM(quantity) AS nfts, MIN(nft_index) AS first_nft, MAX(nft_index + quantity - 1) AS last_nft, SUM(CASE WHEN status = 'Matured' THEN quantity ELSE 0 END) AS matured")
            ->groupBy('slot_code', 'purchased_at')
            ->orderByDesc('purchased_at')
            ->limit($limit)
            ->get()
            ->map(function ($b) {
                $b->booked_at = \Illuminate\Support\Carbon::parse($b->purchased_at);
                $b->status_label = (int) $b->matured === 0 ? 'Active'
                    : ((int) $b->matured >= (int) $b->nfts ? 'Matured' : 'Partly Matured');

                return $b;
            });
    }

    public function profile(Request $request): View
    {
        return view('user.profile', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'user_name' => ['required', 'string', 'min:2', 'max:120'],
            'contact' => ['required', 'string', 'min:7', 'max:25'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_profile_image' => ['nullable', 'boolean'],
        ]);

        $updatePayload = [
            'user_name' => $data['user_name'],
            'contact' => $data['contact'],
        ];

        $deleteOldAvatar = function (?string $existingPath): void {
            if ($existingPath && str_starts_with($existingPath, 'uploads/avatars/')) {
                $full = public_path($existingPath);
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        };

        if ($request->boolean('remove_profile_image')) {
            $deleteOldAvatar($user->profile_image);
            $updatePayload['profile_image'] = null;
        }

        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');
            $dir = public_path('uploads/avatars');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = strtolower($user->user_id) . '-' . time() . '.' . $ext;
            $file->move($dir, $filename);

            $deleteOldAvatar($user->profile_image);
            $updatePayload['profile_image'] = 'uploads/avatars/' . $filename;
        }

        $user->update($updatePayload);

        return back()->with('success', 'Profile details updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password does not match.']);
        }

        $user->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Password changed successfully.');
    }

    public function totalEarningHistory(Request $request): View
    {
        $user = $request->user();

        $credits = EwalletTransaction::query()
            ->where('user_id', $user->user_id)
            ->where('direction', 'Credit')
            ->orderByDesc('occurred_at')
            ->get();

        $dailyRows = $credits->groupBy(fn ($tx) => $tx->occurred_at->timezone('Asia/Kolkata')->format('Y-m-d'))
            ->map(function ($group, $date) {
                return [
                    'date' => Carbon::parse($date)->format('d M Y'),
                    'count' => $group->count(),
                    'total' => round((float) $group->sum('amount'), 2),
                    'types' => $group->pluck('type')->unique()->implode(', '),
                ];
            });

        $payouts = MaturityPayout::query()
            ->where('user_id', $user->user_id)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        return view('user.total-earning-history', [
            'user' => $user,
            'dailyRows' => $dailyRows,
            'payouts' => $payouts,
            'totalWalletCredits' => round((float) $credits->sum('amount'), 2),
        ]);
    }

    public function myReferrals(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));

        $query = User::query()
            ->where('sponsor_id', $user->user_id)
            ->newestFirst();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('user_id', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $referrals = $query->paginate(25)->withQueryString();

        return view('user.my-referrals', [
            'user' => $user,
            'referrals' => $referrals,
            'search' => $search,
            'totalDirects' => User::query()->where('sponsor_id', $user->user_id)->count(),
            'activeDirects' => User::query()->where('sponsor_id', $user->user_id)->where('status', 'Active')->count(),
        ]);
    }

    public function teamLevel(Request $request): View
    {
        $user = $request->user();
        $levelFilter = $request->query('level');
        $search = trim((string) $request->query('q', ''));
        $from = $this->validDate($request->query('from'));
        $to = $this->validDate($request->query('to'));

        $query = UserUplineLevel::query()
            ->with('member')
            ->where('ancestor_user_id', $user->user_id)
            ->orderBy('level')
            ->orderByDesc('registration_date');

        if ($levelFilter && is_numeric($levelFilter)) {
            $query->where('level', (int) $levelFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('member_user_name', 'like', "%{$search}%")
                    ->orWhere('member_user_id', 'like', "%{$search}%");
            });
        }

        if ($from) {
            $query->whereDate('registration_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('registration_date', '<=', $to);
        }

        $team = $query->paginate(25)->withQueryString();

        return view('user.team-level', [
            'user' => $user,
            'team' => $team,
            'levelFilter' => $levelFilter,
            'search' => $search,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /** A Y-m-d date from the query string, or null when empty/invalid. */
    private function validDate(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? $value : null;
    }

    public function rewards(Request $request, RewardService $rewardService): View
    {
        $user = $request->user();
        $milestones = RewardMilestone::query()->orderBy('sort_order')->get();
        $metrics = $rewardService->metricsForUser($user->user_id);

        return view('user.rewards', [
            'user' => $user,
            'milestones' => $milestones,
            'metrics' => $metrics,
        ]);
    }

    public function receiveHistory(Request $request): View
    {
        $user = $request->user();
        $from = $request->query('from');
        $to = $request->query('to');
        $search = trim((string) $request->query('q', ''));

        $query = MaturityAllocation::query()
            ->where('receiver_user_id', $user->user_id)
            ->orderByDesc('allocated_at')
            ->orderByDesc('id');

        if ($from) {
            $query->whereDate('allocated_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('allocated_at', '<=', $to);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('contributor_name', 'like', "%{$search}%")
                    ->orWhere('contributor_user_id', 'like', "%{$search}%")
                    ->orWhere('origin_slot_number', 'like', "%{$search}%")
                    ->orWhere('maturity_slot_number', 'like', "%{$search}%");
            });
        }

        $records = $query->paginate(25)->withQueryString();

        return view('user.receive', [
            'user' => $user,
            'records' => $records,
            'from' => $from,
            'to' => $to,
            'search' => $search,
        ]);
    }

    public function payHistory(Request $request): View
    {
        $user = $request->user();
        $from = $request->query('from');
        $to = $request->query('to');
        $search = trim((string) $request->query('q', ''));

        $query = MaturityAllocation::query()
            ->where('contributor_user_id', $user->user_id)
            ->orderByDesc('allocated_at')
            ->orderByDesc('id');

        if ($from) {
            $query->whereDate('allocated_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('allocated_at', '<=', $to);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('receiver_name', 'like', "%{$search}%")
                    ->orWhere('receiver_user_id', 'like', "%{$search}%")
                    ->orWhere('origin_slot_number', 'like', "%{$search}%")
                    ->orWhere('maturity_slot_number', 'like', "%{$search}%");
            });
        }

        $records = $query->paginate(25)->withQueryString();

        return view('user.pay', [
            'user' => $user,
            'records' => $records,
            'from' => $from,
            'to' => $to,
            'search' => $search,
        ]);
    }

    public function support(Request $request): View
    {
        $tickets = SupportTicket::query()
            ->where('user_id', $request->user()->user_id)
            ->orderByDesc('created_at')
            ->get();

        return view('user.support', [
            'user' => $request->user(),
            'tickets' => $tickets,
            'supportEmail' => Setting::getValue('support_email', 'support@example.com'),
            'telegramUrl' => Setting::getValue('telegram_url', 'https://t.me/example'),
        ]);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'min:3', 'max:180'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $user = $request->user();

        SupportTicket::query()->create([
            'ticket_no' => 'TKT-'.strtoupper(substr(uniqid(), -6)),
            'user_id' => $user->user_id,
            'user_name' => $user->user_name,
            'subject' => trim($data['subject']),
            'message' => trim($data['message']),
            'status' => 'Open',
        ]);

        return back()->with('success', 'Support ticket submitted. Our team will respond shortly.');
    }
}
