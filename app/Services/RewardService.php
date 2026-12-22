<?php

namespace App\Services;

use App\Models\NftPurchase;
use App\Models\RewardClaim;
use App\Models\RewardMilestone;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class RewardService
{
    public function metricsForUser(string $userId): array
    {
        $directIds = User::query()
            ->where('sponsor_id', $userId)
            ->pluck('user_id');

        $activeDirectCount = User::query()
            ->where('sponsor_id', $userId)
            ->where('status', 'Active')
            ->count();

        $directBusinessVolume = $directIds->isEmpty()
            ? 0.0
            : (float) NftPurchase::query()
                ->whereIn('user_id', $directIds)
                ->sum('total_amount');

        $claims = RewardClaim::query()
            ->with('milestone')
            ->where('user_id', $userId)
            ->get();

        return [
            'active_directs' => $activeDirectCount,
            'direct_business_volume' => round($directBusinessVolume, 2),
            'rewards_earned' => round((float) $claims->sum('reward_amount'), 2),
            'rewards_held' => round((float) $claims->where('status', 'Held')->sum('reward_amount'), 2),
            'rewards_paid' => round((float) $claims->where('status', 'Paid')->sum('reward_amount'), 2),
            'claims_by_milestone_id' => $claims->keyBy('reward_milestone_id'),
        ];
    }

    /**
     * Evaluates a direct sponsor whenever one of their L1 referrals completes an NFT purchase.
     */
    public function evaluateSponsor(?string $sponsorUserId, ?CarbonInterface $now = null): array
    {
        if (! $sponsorUserId) {
            return [];
        }

        $sponsor = User::query()->where('user_id', $sponsorUserId)->lockForUpdate()->first();
        if (! $sponsor) {
            return [];
        }

        $metrics = $this->metricsForUser($sponsor->user_id);
        $activeDirects = $metrics['active_directs'];
        $volume = $metrics['direct_business_volume'];

        $milestones = RewardMilestone::query()->orderBy('sort_order')->get();
        $unlocked = [];
        $earnedAt = $now ?? Carbon::now('Asia/Kolkata');

        foreach ($milestones as $milestone) {
            if ($activeDirects < $milestone->required_active_directs) {
                continue;
            }
            if ($volume < (float) $milestone->target_business) {
                continue;
            }
            $already = RewardClaim::query()
                ->where('user_id', $sponsor->user_id)
                ->where('reward_milestone_id', $milestone->id)
                ->exists();

            if ($already) {
                continue;
            }

            $claim = RewardClaim::query()->create([
                'user_id' => $sponsor->user_id,
                'reward_milestone_id' => $milestone->id,
                'direct_business_at_claim' => $volume,
                'reward_amount' => $milestone->reward_amount,
                'status' => 'Held',
                'earned_at' => $earnedAt,
            ]);

            $sponsor->rewards_total = round((float) $sponsor->rewards_total + (float) $milestone->reward_amount, 2);
            $sponsor->save();

            $unlocked[] = $claim;
        }

        return $unlocked;
    }
}
