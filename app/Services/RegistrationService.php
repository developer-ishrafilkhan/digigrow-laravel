<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserUplineLevel;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegistrationService
{
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $sponsorCode = trim((string) ($data['sponsor_id'] ?? Setting::getValue('admin_referral_id', 'DGW2026000001')));
            $sponsor = User::query()->where('user_id', $sponsorCode)->first();
            if (! $sponsor) {
                throw new DomainException("Sponsor ID '{$sponsorCode}' does not exist.");
            }

            $userId = $this->generateUniqueUserId();
            $todayIst = Carbon::now('Asia/Kolkata')->toDateString();

            $user = User::query()->create([
                'user_id' => $userId,
                'user_name' => trim($data['user_name']),
                'email' => strtolower(trim($data['email'])),
                'contact' => trim($data['contact']),
                'password' => Hash::make($data['password']),
                'role' => 'member',
                'sponsor_id' => $sponsor->user_id,
                'sponsor_name' => $sponsor->user_name,
                'ewallet_balance' => 0.00,
                'level_income_total' => 0.00,
                'rewards_total' => 0.00,
                'status' => 'Pending',
                'registration_date' => $todayIst,
            ]);

            $this->buildUplineHierarchy($user);

            return $user;
        });
    }

    public function buildUplineHierarchy(User $member): void
    {
        $currentSponsorId = $member->sponsor_id;
        $level = 1;
        $visited = [$member->user_id => true];

        while ($currentSponsorId && $level <= 21 && ! isset($visited[$currentSponsorId])) {
            $visited[$currentSponsorId] = true;
            $ancestor = User::query()->where('user_id', $currentSponsorId)->first();
            if (! $ancestor) {
                break;
            }

            UserUplineLevel::query()->updateOrCreate(
                [
                    'ancestor_user_id' => $ancestor->user_id,
                    'member_user_id' => $member->user_id,
                ],
                [
                    'member_user_name' => $member->user_name,
                    'sponsor_id' => $member->sponsor_id,
                    'sponsor_name' => $member->sponsor_name,
                    'level' => $level,
                    'registration_date' => $member->registration_date,
                    'status' => $member->status,
                ]
            );

            $currentSponsorId = $ancestor->sponsor_id;
            $level++;
        }
    }

    public function generateUniqueUserId(): string
    {
        do {
            $candidate = 'DGW'.str_pad((string) random_int(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
        } while (User::query()->where('user_id', $candidate)->exists());

        return $candidate;
    }
}
