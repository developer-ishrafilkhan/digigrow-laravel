<?php

namespace Tests\Feature;

use App\Models\KycDetail;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserUplineLevel;
use App\Services\RegistrationService;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserEditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);
        Setting::setValue('admin_referral_id', 'DGW2026000001');
        $this->admin = $this->make('DGW2026000001', 'Root Admin', null, 'admin');
        // Tree: admin -> A -> B -> C ; admin -> D
        $this->make('DGW0000000001', 'Asha', 'DGW2026000001');
        $this->make('DGW0000000002', 'Bina', 'DGW0000000001');
        $this->make('DGW0000000003', 'Chetan', 'DGW0000000002');
        $this->make('DGW0000000004', 'Dev', 'DGW2026000001');
    }

    private function make(string $id, string $name, ?string $sponsor, string $role = 'member'): User
    {
        $u = User::query()->create([
            'user_id' => $id, 'user_name' => $name, 'email' => strtolower($id).'@example.com', 'contact' => '9999999999',
            'password' => Hash::make('old-pass'), 'role' => $role, 'status' => 'Active',
            'sponsor_id' => $sponsor, 'sponsor_name' => $sponsor ? User::query()->where('user_id', $sponsor)->value('user_name') : null,
            'registration_date' => '2026-12-01', 'activation_date' => '2026-12-02',
        ]);
        app(RegistrationService::class)->buildUplineHierarchy($u);

        return $u;
    }

    private function form(User $u, array $override = []): array
    {
        return array_merge([
            'user_name' => $u->user_name, 'email' => $u->email, 'contact' => $u->contact,
            'status' => $u->status, 'sponsor_id' => $u->sponsor_id,
            'registration_date' => $u->registration_date?->format('Y-m-d'), 'activation_date' => $u->activation_date?->format('Y-m-d'),
        ], $override);
    }

    private function user(string $id): User
    {
        return User::query()->where('user_id', $id)->firstOrFail();
    }

    public function test_users_page_links_to_edit_page_which_shows_all_fields(): void
    {
        $b = $this->user('DGW0000000002');
        $this->actingAs($this->admin)->get(route('admin.users'))->assertOk()
            ->assertSee(route('admin.users.edit', $b), false)->assertSee('Edit Details');

        $this->actingAs($this->admin)->get(route('admin.users.edit', $b))->assertOk()
            ->assertSee('Bina')->assertSee('dgw0000000002@example.com')->assertSee('DGW0000000001')
            ->assertSee('name="sponsor_id"', false)->assertSee('name="status"', false)->assertSee('name="new_password"', false)
            ->assertSee('has not submitted KYC');

        $member = $this->user('DGW0000000004');
        $this->actingAs($member)->get(route('admin.users.edit', $b))->assertRedirect();
        $this->actingAs($member)->post(route('admin.users.update', $b), $this->form($b, ['user_name' => 'Hacked']))->assertRedirect();
        $this->assertSame('Bina', $this->user('DGW0000000002')->user_name);
    }

    public function test_admin_edits_details_and_name_is_copied_to_team_records(): void
    {
        $b = $this->user('DGW0000000002');
        $this->actingAs($this->admin)->post(route('admin.users.update', $b), $this->form($b, [
            'user_name' => 'Bina Sharma', 'email' => 'BINA@Mail.com', 'contact' => '8888888888',
            'status' => 'Suspended', 'registration_date' => '2026-11-15', 'activation_date' => '',
            'new_password' => 'brandnew1',
        ]))->assertRedirect(route('admin.users.edit', $b))->assertSessionHas('success');

        $b = $this->user('DGW0000000002');
        $this->assertSame(['Bina Sharma', 'bina@mail.com', '8888888888', 'Suspended', '2026-11-15'],
            [$b->user_name, $b->email, $b->contact, $b->status, $b->registration_date->format('Y-m-d')]);
        $this->assertNull($b->activation_date);
        $this->assertTrue(Hash::check('brandnew1', $b->password));

        // C's sponsor name and the team tree follow the new name, status and date.
        $this->assertSame('Bina Sharma', $this->user('DGW0000000003')->sponsor_name);
        $this->assertSame(0, UserUplineLevel::query()->where('member_user_id', 'DGW0000000002')->where('member_user_name', '!=', 'Bina Sharma')->count());
        $this->assertSame(0, UserUplineLevel::query()->where('sponsor_id', 'DGW0000000002')->where('sponsor_name', '!=', 'Bina Sharma')->count());
        $this->assertSame(['Suspended'], UserUplineLevel::query()->where('member_user_id', 'DGW0000000002')->distinct()->pluck('status')->all());
    }

    public function test_blank_password_keeps_the_old_one_and_email_must_be_unique(): void
    {
        $b = $this->user('DGW0000000002');
        $this->actingAs($this->admin)->post(route('admin.users.update', $b), $this->form($b, ['new_password' => '']))
            ->assertSessionHas('success', 'No changes to save for DGW0000000002.');
        $this->assertTrue(Hash::check('old-pass', $this->user('DGW0000000002')->password));

        $this->actingAs($this->admin)->post(route('admin.users.update', $b), $this->form($b, ['email' => 'dgw0000000001@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_changing_sponsor_moves_member_and_team_and_rebuilds_levels(): void
    {
        // Move B (with C below) from A to D.
        $b = $this->user('DGW0000000002');
        $this->actingAs($this->admin)->post(route('admin.users.update', $b), $this->form($b, ['sponsor_id' => 'dgw0000000004']))
            ->assertSessionHas('success');

        $b = $this->user('DGW0000000002');
        $this->assertSame(['DGW0000000004', 'Dev'], [$b->sponsor_id, $b->sponsor_name]);

        $levels = fn (string $member) => UserUplineLevel::query()->where('member_user_id', $member)->orderBy('level')->pluck('ancestor_user_id', 'level')->all();
        $this->assertSame([1 => 'DGW0000000004', 2 => 'DGW2026000001'], $levels('DGW0000000002'));
        $this->assertSame([1 => 'DGW0000000002', 2 => 'DGW0000000004', 3 => 'DGW2026000001'], $levels('DGW0000000003'));
        $this->assertSame(0, UserUplineLevel::query()->where('ancestor_user_id', 'DGW0000000001')->count()); // A no longer has a team

        $this->actingAs($this->admin)->get(route('admin.team-level', ['level' => 2]))->assertOk();
    }

    public function test_sponsor_cannot_be_self_downline_or_unknown(): void
    {
        $a = $this->user('DGW0000000001');
        foreach (['DGW0000000001' => 'own sponsor', 'DGW0000000003' => 'own team', 'DGW9999999999' => 'does not exist'] as $sponsor => $msg) {
            $this->actingAs($this->admin)->post(route('admin.users.update', $a), $this->form($a, ['sponsor_id' => $sponsor, 'user_name' => 'Changed']))
                ->assertSessionHas('error', fn ($e) => str_contains($e, $msg));
        }
        $a = $this->user('DGW0000000001');
        $this->assertSame(['DGW2026000001', 'Asha'], [$a->sponsor_id, $a->user_name]); // nothing saved
    }

    public function test_admin_account_status_and_sponsor_stay_fixed(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.update', $this->admin), $this->form($this->admin, [
            'user_name' => 'Chief Admin', 'status' => 'Suspended', 'sponsor_id' => 'DGW0000000001',
        ]))->assertSessionHas('success');

        $admin = $this->user('DGW2026000001');
        $this->assertSame(['Chief Admin', 'Active', null], [$admin->user_name, $admin->status, $admin->sponsor_id]);
        $this->assertSame('Chief Admin', $this->user('DGW0000000004')->sponsor_name);
    }

    public function test_admin_can_edit_kyc_bank_details(): void
    {
        KycDetail::query()->create([
            'user_id' => 'DGW0000000001', 'user_name' => 'Asha', 'email' => 'dgw0000000001@example.com',
            'bank_name' => 'Old Bank', 'account_holder_name' => 'Asha', 'account_number' => '111', 'ifsc_code' => 'OLD0001',
            'upi_id' => 'asha@old', 'status' => 'Success',
        ]);
        $a = $this->user('DGW0000000001');
        $this->actingAs($this->admin)->get(route('admin.users.edit', $a))->assertOk()->assertSee('Old Bank');

        $this->actingAs($this->admin)->post(route('admin.users.update', $a), $this->form($a, [
            'user_name' => 'Asha Rani',
            'kyc' => ['bank_name' => 'SBI', 'account_holder_name' => 'Asha Rani', 'account_number' => '222333', 'ifsc_code' => 'sbin0001234', 'upi_id' => 'asha@sbi'],
        ]))->assertSessionHas('success', fn ($m) => str_contains($m, 'KYC bank details'));

        $kyc = KycDetail::query()->where('user_id', 'DGW0000000001')->first();
        $this->assertSame(['SBI', 'Asha Rani', '222333', 'SBIN0001234', 'asha@sbi', 'Asha Rani', 'Success'],
            [$kyc->bank_name, $kyc->account_holder_name, $kyc->account_number, $kyc->ifsc_code, $kyc->upi_id, $kyc->user_name, $kyc->status]);
    }

    public function test_unsuspending_restores_pending_for_members_who_never_bought(): void
    {
        $never = $this->user('DGW0000000003');
        $never->update(['status' => 'Pending']);
        UserUplineLevel::query()->where('member_user_id', $never->user_id)->update(['status' => 'Pending']);
        $buyer = $this->user('DGW0000000004');
        \App\Models\NftPurchase::query()->create([
            'user_id' => $buyer->user_id, 'user_name' => $buyer->user_name, 'slot_number' => 1, 'slot_code' => '0000001',
            'nft_index' => 1, 'quantity' => 1, 'maturity_slot_number' => 4, 'status' => 'Active',
            'ist_purchase_date' => '2026-12-14', 'purchased_at' => '2026-12-14 10:00:00',
        ]);

        foreach ([[$never, 'Pending'], [$buyer, 'Active']] as [$m, $restored]) {
            $this->actingAs($this->admin)->post(route('admin.users.toggle-status', $m))->assertRedirect();
            $this->assertSame('Suspended', $m->fresh()->status);
            $this->actingAs($this->admin)->post(route('admin.users.toggle-status', $m))->assertRedirect();
            $this->assertSame($restored, $m->fresh()->status);
            $this->assertSame([$restored], UserUplineLevel::query()->where('member_user_id', $m->user_id)->distinct()->pluck('status')->all());
        }
    }

    public function test_member_team_level_page_filters_by_registration_date(): void
    {
        UserUplineLevel::query()->where('member_user_id', 'DGW0000000002')->update(['registration_date' => '2026-12-05']);
        UserUplineLevel::query()->where('member_user_id', 'DGW0000000003')->update(['registration_date' => '2026-12-10']);
        $asha = $this->user('DGW0000000001');

        // rows are identified by their registration date (names also appear in the sponsor columns)
        $this->actingAs($asha)->get(route('user.team-level'))->assertOk()->assertSee('05 Dec 2026')->assertSee('10 Dec 2026');
        $this->actingAs($asha)->get(route('user.team-level', ['from' => '2026-12-08']))->assertOk()
            ->assertDontSee('05 Dec 2026')->assertSee('10 Dec 2026')->assertSee('value="2026-12-08"', false)->assertSee('Clear');
        $this->actingAs($asha)->get(route('user.team-level', ['from' => '2026-12-01', 'to' => '2026-12-06']))->assertOk()
            ->assertSee('05 Dec 2026')->assertDontSee('10 Dec 2026');
        $this->actingAs($asha)->get(route('user.team-level', ['from' => 'not-a-date']))->assertOk()->assertSee('05 Dec 2026')->assertSee('10 Dec 2026');
    }
}
