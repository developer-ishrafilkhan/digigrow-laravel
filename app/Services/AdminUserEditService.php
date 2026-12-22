<?php

namespace App\Services;

use App\Models\KycDetail;
use App\Models\User;
use App\Models\UserUplineLevel;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Admin edits to a member's details, keeping the copies of those details elsewhere in step:
 * the name in the team tree and on the sponsor columns of their referrals, the status and
 * registration date in the team tree, and the whole team tree when the sponsor changes.
 * Financial history (ledger, incomes, payouts) keeps the details as they were at the time.
 */
class AdminUserEditService
{
    public function __construct(private RegistrationService $registration)
    {
    }

    /** @return array<int, string> the labels of the fields that changed */
    public function update(User $member, array $data): array
    {
        return DB::transaction(function () use ($member, $data) {
            $member = User::query()->lockForUpdate()->findOrFail($member->id);
            $changed = [];

            $fields = [
                'user_name' => 'Name', 'email' => 'Email', 'contact' => 'Mobile',
                'registration_date' => 'Registration date', 'activation_date' => 'Activation date',
            ];
            if (! $member->isAdmin()) {
                $fields['status'] = 'Status';
            }

            $oldName = $member->user_name;
            foreach ($fields as $field => $label) {
                if (! array_key_exists($field, $data)) {
                    continue;
                }
                $new = $data[$field];
                $current = $member->{$field};
                if ($current instanceof \DateTimeInterface) {
                    $current = $current->format('Y-m-d');
                }
                if ((string) $current !== (string) $new) {
                    $member->{$field} = $new === '' ? null : $new;
                    $changed[] = $label;
                }
            }

            if (! empty($data['new_password'])) {
                $member->password = Hash::make($data['new_password']);
                $changed[] = 'Password';
            }

            if (array_key_exists('profile_image', $data)) {
                $member->profile_image = $data['profile_image'];
                $changed[] = 'Profile photo';
            }

            $sponsorChanged = false;
            if (! $member->isAdmin() && ! empty($data['sponsor_id'])) {
                $newSponsorId = strtoupper(trim($data['sponsor_id']));
                if ($newSponsorId !== (string) $member->sponsor_id) {
                    $sponsor = $this->validSponsor($member, $newSponsorId);
                    $member->sponsor_id = $sponsor->user_id;
                    $member->sponsor_name = $sponsor->user_name;
                    $sponsorChanged = true;
                    $changed[] = 'Sponsor';
                }
            }

            $member->save();

            if ($oldName !== $member->user_name) {
                User::query()->where('sponsor_id', $member->user_id)->update(['sponsor_name' => $member->user_name]);
                UserUplineLevel::query()->where('member_user_id', $member->user_id)->update(['member_user_name' => $member->user_name]);
                UserUplineLevel::query()->where('sponsor_id', $member->user_id)->update(['sponsor_name' => $member->user_name]);
            }

            $treeUpdate = [];
            if (in_array('Status', $changed, true)) {
                $treeUpdate['status'] = $member->status;
            }
            if (in_array('Registration date', $changed, true)) {
                $treeUpdate['registration_date'] = $member->registration_date;
            }
            if ($treeUpdate) {
                UserUplineLevel::query()->where('member_user_id', $member->user_id)->update($treeUpdate);
            }

            if ($sponsorChanged) {
                $this->rebuildTree($member);
            }

            if (isset($data['kyc']) && ($kyc = KycDetail::query()->where('user_id', $member->user_id)->first())) {
                $kyc->fill($data['kyc']);
                if ($kyc->isDirty()) {
                    $changed[] = 'KYC bank details';
                }
                $kyc->user_name = $member->user_name;
                $kyc->email = $member->email;
                $kyc->save();
            } elseif (($kyc = KycDetail::query()->where('user_id', $member->user_id)->first())) {
                $kyc->update(['user_name' => $member->user_name, 'email' => $member->email]);
            }

            return $changed;
        });
    }

    private function validSponsor(User $member, string $sponsorId): User
    {
        if ($sponsorId === $member->user_id) {
            throw new DomainException('A member cannot be their own sponsor.');
        }
        $sponsor = User::query()->where('user_id', $sponsorId)->first();
        if (! $sponsor) {
            throw new DomainException("Sponsor ID '{$sponsorId}' does not exist.");
        }
        if (in_array($sponsorId, $this->downlineIds($member->user_id), true)) {
            throw new DomainException("{$sponsorId} is in {$member->user_id}'s own team, so it cannot become their sponsor.");
        }

        return $sponsor;
    }

    /** Every member below this one, at any depth, nearest first. */
    private function downlineIds(string $userId): array
    {
        $all = [];
        $frontier = [$userId];
        while ($frontier) {
            $next = User::query()->whereIn('sponsor_id', $frontier)->pluck('user_id')->all();
            $next = array_values(array_diff($next, $all, [$userId]));
            $all = array_merge($all, $next);
            $frontier = $next;
        }

        return $all;
    }

    /** Rebuilds the upline rows (levels 1–21) of the member and their whole team after a sponsor change. */
    private function rebuildTree(User $member): void
    {
        foreach (array_merge([$member->user_id], $this->downlineIds($member->user_id)) as $id) {
            UserUplineLevel::query()->where('member_user_id', $id)->delete();
            $this->registration->buildUplineHierarchy(User::query()->where('user_id', $id)->first());
        }
    }
}
