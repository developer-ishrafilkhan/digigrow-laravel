<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\KycDetail;
use App\Models\LevelIncome;
use App\Models\MaturityAllocation;
use App\Models\MaturityPayout;
use App\Models\NftPurchase;
use App\Models\NftSlot;
use App\Models\RewardClaim;
use App\Models\RewardMilestone;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserUplineLevel;
use App\Models\Withdrawal;
use App\Services\BookingWindowService;
use App\Services\LevelIncomeService;
use App\Services\RegistrationService;
use App\Services\SlotMaturityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function overview(Request $request, BookingWindowService $bookingWindow, SlotMaturityService $slotMaturityService): View
    {
        $slotMaturityService->ensureDailySlotOpened();
        $admin = $request->user();

        return view('admin.overview', [
            'user' => $admin,
            'totalUsers' => User::query()->where('role', 'member')->count(),
            'activeUsers' => User::query()->where('role', 'member')->where('status', 'Active')->count(),
            'totalWalletLiability' => (float) User::query()->sum('ewallet_balance'),
            'pendingDepositsCount' => Deposit::query()->where('status', 'Pending')->count(),
            'pendingWithdrawalsCount' => Withdrawal::query()->where('status', 'Pending')->count(),
            'pendingKycCount' => KycDetail::query()->where('status', 'Pending')->count(),
            'openTicketsCount' => SupportTicket::query()->where('status', 'Open')->count(),
            'openSlot' => NftSlot::query()->where('status', 'Open')->orderBy('slot_number')->first(),
            'totalNftsSold' => (int) NftPurchase::query()->sum('quantity'),
            'adminReferralId' => Setting::getValue('admin_referral_id', 'DGW2026000001'),
            'window' => $bookingWindow->status(),
            'recentUsers' => User::query()->orderByDesc('id')->limit(6)->get(),
        ]);
    }

    public function users(Request $request): View
    {
        [$from, $to] = $this->dateRange($request);

        return view('admin.users', [
            'user' => $request->user(),
            'users' => $this->filteredUsers($request)->paginate(25)->withQueryString(),
            'search' => trim((string) $request->query('q', '')),
            'statusFilter' => $request->query('status'),
            'from' => $from,
            'to' => $to,
            'totalCount' => User::query()->count(),
        ]);
    }

    public function storeUser(Request $request, RegistrationService $registrationService): RedirectResponse
    {
        $data = $request->validate([
            'user_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'contact' => ['required', 'string', 'min:7', 'max:25'],
            'sponsor_id' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        try {
            $member = $registrationService->register($data);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Member {$member->user_name} ({$member->user_id}) created.");
    }

    public function editUser(Request $request, User $member): View
    {
        return view('admin.user-edit', [
            'user' => $request->user(),
            'member' => $member,
            'kyc' => KycDetail::query()->where('user_id', $member->user_id)->first(),
            'directCount' => User::query()->where('sponsor_id', $member->user_id)->count(),
        ]);
    }

    public function updateUser(Request $request, User $member, \App\Services\AdminUserEditService $editor): RedirectResponse
    {
        $hasKyc = KycDetail::query()->where('user_id', $member->user_id)->exists();
        $data = $request->validate([
            'user_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:160', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($member->id)],
            'contact' => ['required', 'string', 'min:7', 'max:25'],
            'status' => ['nullable', 'in:Pending,Active,Suspended'],
            'sponsor_id' => ['nullable', 'string', 'max:30'],
            'registration_date' => ['nullable', 'date_format:Y-m-d'],
            'activation_date' => ['nullable', 'date_format:Y-m-d'],
            'new_password' => ['nullable', 'string', 'min:6', 'max:100'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_profile_image' => ['nullable', 'boolean'],
            'kyc.bank_name' => [$hasKyc ? 'required' : 'nullable', 'string', 'max:120'],
            'kyc.account_holder_name' => [$hasKyc ? 'required' : 'nullable', 'string', 'max:120'],
            'kyc.account_number' => [$hasKyc ? 'required' : 'nullable', 'string', 'max:30'],
            'kyc.ifsc_code' => [$hasKyc ? 'required' : 'nullable', 'string', 'max:20'],
            'kyc.upi_id' => [$hasKyc ? 'required' : 'nullable', 'string', 'max:120'],
        ]);

        $payload = [
            'user_name' => trim($data['user_name']),
            'email' => strtolower(trim($data['email'])),
            'contact' => trim($data['contact']),
            'registration_date' => $data['registration_date'] ?? '',
            'activation_date' => $data['activation_date'] ?? '',
            'new_password' => $data['new_password'] ?? null,
            'sponsor_id' => $data['sponsor_id'] ?? null,
        ];
        if (! empty($data['status'])) {
            $payload['status'] = $data['status'];
        }
        if ($hasKyc && isset($data['kyc'])) {
            $payload['kyc'] = array_map(fn ($v) => trim((string) $v), $data['kyc']);
            $payload['kyc']['ifsc_code'] = strtoupper($payload['kyc']['ifsc_code']);
        }

        $oldAvatar = $member->profile_image;
        $newAvatar = null;
        if ($request->hasFile('profile_image')) {
            $dir = public_path('uploads/avatars');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('profile_image');
            $ext = strtolower($file->extension() ?: 'png');
            $name = strtolower($member->user_id).'-'.time().'.'.$ext;
            $file->move($dir, $name);
            $payload['profile_image'] = $newAvatar = 'uploads/avatars/'.$name;
        } elseif ($request->boolean('remove_profile_image') && $oldAvatar) {
            $payload['profile_image'] = null;
        }

        try {
            $changed = $editor->update($member, $payload);
        } catch (DomainException $e) {
            if ($newAvatar) {
                @unlink(public_path($newAvatar));
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        if (array_key_exists('profile_image', $payload) && $oldAvatar && str_starts_with($oldAvatar, 'uploads/avatars/') && is_file(public_path($oldAvatar))) {
            @unlink(public_path($oldAvatar));
        }

        $message = $changed
            ? "Updated {$member->user_id}: ".implode(', ', $changed).'.'
            : "No changes to save for {$member->user_id}.";

        return redirect()->route('admin.users.edit', $member)->with('success', $message);
    }

    public function resetPassword(Request $request, User $member): RedirectResponse
    {
        $data = $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $member->update(['password' => Hash::make($data['new_password'])]);

        return back()->with('success', "Password reset for {$member->user_name} ({$member->user_id}).");
    }

    public function toggleStatus(User $member): RedirectResponse
    {
        if ($member->isAdmin()) {
            return back()->with('error', 'Root administrator status cannot be changed.');
        }

        // Un-suspending restores the member's real state: Active only if they have bought an NFT,
        // otherwise back to Pending (so they don't count as an active direct without buying).
        $next = $member->status === 'Suspended'
            ? (NftPurchase::query()->where('user_id', $member->user_id)->exists() ? 'Active' : 'Pending')
            : 'Suspended';
        $member->update(['status' => $next]);

        UserUplineLevel::query()
            ->where('member_user_id', $member->user_id)
            ->update(['status' => $next]);

        return back()->with('success', "Status for {$member->user_id} updated to {$next}.");
    }

    public function exportUsersPdf(Request $request): HttpResponse
    {
        $users = $this->filteredUsers($request)->get();
        $pdf = Pdf::loadView('exports.users-pdf', [
            'users' => $users,
            'generatedAt' => Carbon::now('Asia/Kolkata')->format('d M Y, h:i A').' IST',
        ])->setPaper('a4', 'landscape');

        return $pdf->download('digigrow-users-'.now('Asia/Kolkata')->format('Ymd-His').'.pdf');
    }

    public function exportUsersExcel(Request $request): StreamedResponse
    {
        $users = $this->filteredUsers($request)->get();
        $filename = 'digigrow-users-'.now('Asia/Kolkata')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($users) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['S.No', 'User Name', 'User ID', 'Sponsor Name', 'Sponsor ID', 'Contact', 'Email', 'E-Wallet (INR)', 'Level Income (INR)', 'Rewards (INR)', 'Reg. Date', 'Activation Date', 'Status']);
            foreach ($users as $idx => $u) {
                fputcsv($out, [
                    $users->count() - $idx,
                    $u->user_name,
                    $u->user_id,
                    $u->sponsor_name ?? '—',
                    $u->sponsor_id ?? '—',
                    $u->contact,
                    $u->email,
                    number_format((float) $u->ewallet_balance, 2, '.', ''),
                    number_format((float) $u->level_income_total, 2, '.', ''),
                    number_format((float) $u->rewards_total, 2, '.', ''),
                    $u->registration_date?->format('Y-m-d') ?? '—',
                    $u->activation_date?->format('Y-m-d') ?? '—',
                    $u->status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function referrals(Request $request): View
    {
        $admin = $request->user();
        $referrals = User::query()
            ->where(function ($q) use ($admin) {
                $q->where('sponsor_id', $admin->user_id)
                    ->orWhere('sponsor_id', Setting::getValue('admin_referral_id', 'DGW2026000001'));
            })
            ->orderByDesc('registration_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('admin.referrals', [
            'user' => $admin,
            'referrals' => $referrals,
        ]);
    }

    public function teamLevel(Request $request): View
    {
        $levelFilter = $request->query('level');
        $search = trim((string) $request->query('q', ''));
        [$from, $to] = $this->dateRange($request);

        $query = UserUplineLevel::query()
            ->leftJoin('users as member', 'member.user_id', '=', 'user_upline_levels.member_user_id')
            ->select('user_upline_levels.*', 'member.activation_date as member_activation_date')
            ->where('user_upline_levels.ancestor_user_id', $request->user()->user_id)
            ->orderBy('user_upline_levels.level')
            ->orderByDesc('user_upline_levels.registration_date');

        if ($levelFilter && is_numeric($levelFilter)) {
            $query->where('user_upline_levels.level', (int) $levelFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('user_upline_levels.member_user_name', 'like', "%{$search}%")
                    ->orWhere('user_upline_levels.member_user_id', 'like', "%{$search}%");
            });
        }
        $this->applyDateRange($query, 'user_upline_levels.registration_date', $from, $to);

        return view('admin.team-level', [
            'user' => $request->user(),
            'team' => $query->paginate(25)->withQueryString(),
            'levelFilter' => $levelFilter,
            'search' => $search,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function levelIncome(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $query = LevelIncome::query()->orderByDesc('achievement_at')->orderByDesc('id');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('beneficiary_user_id', 'like', "%{$search}%")
                    ->orWhere('beneficiary_name', 'like', "%{$search}%")
                    ->orWhere('buyer_user_id', 'like', "%{$search}%")
                    ->orWhere('buyer_name', 'like', "%{$search}%")
                    ->orWhere('slot_code', 'like', "%{$search}%");
            });
        }
        if ($status && in_array($status, ['Pending', 'Locked', 'Paid'], true)) {
            $query->where('status', $status);
        }
        [$from, $to] = $this->dateRange($request);
        $this->applyDateRange($query, 'ist_achievement_date', $from, $to);

        return view('admin.level-income', [
            'from' => $from,
            'to' => $to,
            'user' => $request->user(),
            'records' => $query->paginate(25)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'rates' => LevelIncomeService::LEVEL_RATES,
            'totalPending' => (float) LevelIncome::query()->where('status', 'Pending')->sum('amount'),
            'totalLocked' => (float) LevelIncome::query()->where('status', 'Locked')->sum('amount'),
            'totalPaid' => (float) LevelIncome::query()->where('status', 'Paid')->sum('amount'),
        ]);
    }

    public function rewards(Request $request): View
    {
        $milestones = RewardMilestone::query()->orderBy('sort_order')->get();
        $claims = RewardClaim::query()->with('milestone')->orderByDesc('earned_at')->paginate(25);

        return view('admin.rewards', [
            'user' => $request->user(),
            'milestones' => $milestones,
            'claims' => $claims,
            'totalHeld' => (float) RewardClaim::query()->where('status', 'Held')->sum('reward_amount'),
            'totalPaid' => (float) RewardClaim::query()->where('status', 'Paid')->sum('reward_amount'),
        ]);
    }

    public function receiveHistory(Request $request): View
    {
        $payouts = MaturityPayout::query()->orderByDesc('paid_at')->orderByDesc('id')->paginate(25);

        return view('admin.receive', [
            'user' => $request->user(),
            'payouts' => $payouts,
        ]);
    }

    public function payHistory(Request $request): View
    {
        $allocations = MaturityAllocation::query()->orderByDesc('allocated_at')->orderByDesc('id')->paginate(25);

        return view('admin.pay', [
            'user' => $request->user(),
            'allocations' => $allocations,
        ]);
    }

    public function totalEarningHistory(Request $request): View
    {
        $payouts = MaturityPayout::query()->orderByDesc('paid_at')->orderByDesc('id')->paginate(25);

        return view('admin.total-earning-history', [
            'user' => $request->user(),
            'payouts' => $payouts,
            'totalSelfBonus' => (float) MaturityPayout::query()->sum('self_bonus_amount'),
            'totalLevelPaid' => (float) LevelIncome::query()->where('status', 'Paid')->sum('amount'),
            'totalRewardsPaid' => (float) RewardClaim::query()->where('status', 'Paid')->sum('reward_amount'),
        ]);
    }

    public function support(Request $request): View
    {
        $tickets = SupportTicket::query()->orderByDesc('created_at')->paginate(25);

        return view('admin.support', [
            'user' => $request->user(),
            'tickets' => $tickets,
            'supportEmail' => Setting::getValue('support_email', 'support@example.com'),
        ]);
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'admin_reply' => ['required', 'string', 'min:2', 'max:2000'],
            'status' => ['required', 'in:Answered,Closed'],
        ]);

        $ticket->update([
            'admin_reply' => trim($data['admin_reply']),
            'status' => $data['status'],
            'replied_by' => $request->user()->user_id,
            'replied_at' => Carbon::now('Asia/Kolkata'),
        ]);

        return back()->with('success', "Replied to ticket {$ticket->ticket_no}.");
    }

    private function filteredUsers(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = $request->query('status');
        [$from, $to] = $this->dateRange($request);

        $query = User::query()->newestFirst();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('user_id', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('contact', 'like', "%{$search}%")
                    ->orWhere('sponsor_id', 'like', "%{$search}%")
                    ->orWhere('sponsor_name', 'like', "%{$search}%");
            });
        }
        if ($statusFilter && in_array($statusFilter, ['Active', 'Pending', 'Suspended'], true)) {
            $query->where('status', $statusFilter);
        }
        $this->applyDateRange($query, 'registration_date', $from, $to);

        return $query;
    }

    /**
     * Reads ?from=YYYY-MM-DD&to=YYYY-MM-DD. Invalid values are ignored and a
     * reversed range is swapped, so a bad URL never errors.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function dateRange(Request $request): array
    {
        $parse = function ($value): ?string {
            if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return null;
            }
            [$y, $m, $d] = array_map('intval', explode('-', $value));

            return checkdate($m, $d, $y) ? $value : null;
        };

        $from = $parse($request->query('from'));
        $to = $parse($request->query('to'));
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function applyDateRange($query, string $column, ?string $from, ?string $to): void
    {
        if ($from) {
            $query->whereDate($column, '>=', $from);
        }
        if ($to) {
            $query->whereDate($column, '<=', $to);
        }
    }
}
