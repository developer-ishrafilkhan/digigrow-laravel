<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\LevelIncome;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserUplineLevel;
use App\Services\DepositWithdrawalService;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelUpdatesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);
        Setting::setValue('admin_referral_id', 'DGW2026000001');

        $this->admin = $this->member('DGW2026000001', 'Root Admin', null, '2026-11-01', 'admin', 'Active', '2026-11-01');
        $this->member('DGW1000000001', 'Asha Early', 'DGW2026000001', '2026-11-05', 'member', 'Active', '2026-11-06');
        $this->member('DGW1000000002', 'Bina Middle', 'DGW2026000001', '2026-11-20', 'member', 'Pending', null);
        $this->member('DGW1000000003', 'Chetan Late', 'DGW1000000001', '2026-12-10', 'member', 'Active', '2026-12-11');
    }

    protected function tearDown(): void
    {
        foreach (glob(public_path('uploads/payment-qr/*-qr-*.png')) ?: [] as $f) {
            if (filemtime($f) >= ($this->startedAt ?? PHP_INT_MAX)) {
                @unlink($f);
            }
        }
        parent::tearDown();
    }

    private ?int $startedAt = null;

    private function member(string $id, string $name, ?string $sponsorId, string $reg, string $role = 'member', string $status = 'Active', ?string $act = null): User
    {
        return User::query()->create([
            'user_id' => $id, 'user_name' => $name, 'email' => strtolower($id).'@example.com', 'contact' => '9999999999',
            'password' => Hash::make('x'), 'role' => $role, 'status' => $status,
            'sponsor_id' => $sponsorId, 'sponsor_name' => $sponsorId ? User::query()->where('user_id', $sponsorId)->value('user_name') : null,
            'registration_date' => $reg, 'activation_date' => $act,
        ]);
    }

    // 1. Dashboard – Newest Members
    public function test_dashboard_newest_members_show_sponsor_name_and_id(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Newest Members', 'Sponsor Name', 'Sponsor ID', 'E-Wallet'])
            ->assertSeeInOrder(['Chetan Late', 'DGW1000000003', 'Asha Early', 'DGW1000000001']);
    }

    // 2. Users Details – sponsor columns + date range
    public function test_users_page_has_sponsor_columns_and_date_range_filter(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSeeInOrder(['User ID', 'Sponsor Name', 'Sponsor ID', 'Contact / Email'])
            ->assertSee('name="from"', false)->assertSee('name="to"', false);

        $res = $this->actingAs($this->admin)->get(route('admin.users', ['from' => '2026-11-10', 'to' => '2026-11-30']))->assertOk();
        $res->assertSee('Bina Middle')->assertDontSee('Asha Early')->assertDontSee('Chetan Late')->assertSee('Clear dates');

        // Reversed range is swapped; nonsense dates are ignored instead of erroring.
        $this->actingAs($this->admin)->get(route('admin.users', ['from' => '2026-11-30', 'to' => '2026-11-10']))
            ->assertOk()->assertSee('Bina Middle')->assertDontSee('Chetan Late');
        $this->actingAs($this->admin)->get(route('admin.users', ['from' => '2026-02-31', 'to' => 'banana']))
            ->assertOk()->assertSee('Chetan Late')->assertSee('Asha Early');
    }

    public function test_users_page_lists_newest_registrations_first(): void
    {
        // An imported member with a legacy serial must not push new sign-ups down.
        User::query()->where('user_id', 'DGW1000000001')->update(['legacy_sno' => 999]);
        $this->member('DGW1000000004', 'Dev Newest', 'DGW2026000001', '2026-12-12');
        $this->member('DGW1000000005', 'Esha Same Day Later', 'DGW2026000001', '2026-12-12');

        $this->actingAs($this->admin)->get(route('admin.users'))->assertOk()
            ->assertSeeInOrder(['Esha Same Day Later', 'Dev Newest', 'Chetan Late', 'Bina Middle', 'Asha Early', 'Root Admin']);
    }

    public function test_users_csv_export_follows_the_date_filter(): void
    {
        $csv = $this->actingAs($this->admin)->get(route('admin.users.export.excel', ['from' => '2026-12-01']))->assertOk()->streamedContent();

        $this->assertStringContainsString('"Sponsor Name","Sponsor ID"', $csv);
        $this->assertStringContainsString('Chetan Late', $csv);
        $this->assertStringNotContainsString('Bina Middle', $csv);
    }

    // 4. My Referral History
    public function test_referrals_show_sno_sponsor_and_activation_date(): void
    {
        $this->actingAs($this->admin)->get(route('admin.referrals'))
            ->assertOk()
            ->assertSeeInOrder(['S.No.', 'User Name', 'User ID', 'Sponsor Name', 'Sponsor ID', 'Reg. Date', 'Activation Date'])
            ->assertSee('06 Nov 2026')          // Asha activation
            ->assertSee('Not activated')        // Bina pending
            ->assertSee('Root Admin')
            ->assertDontSee('Chetan Late');     // sponsored by Asha, not a direct referral
    }

    // 5. Team Level History
    public function test_team_level_shows_new_columns_and_filters_by_date(): void
    {
        foreach ([['DGW1000000001', 'Asha Early', 1, '2026-11-05', 'DGW2026000001', 'Root Admin'],
                  ['DGW1000000002', 'Bina Middle', 1, '2026-11-20', 'DGW2026000001', 'Root Admin'],
                  ['DGW1000000003', 'Chetan Late', 2, '2026-12-10', 'DGW1000000001', 'Asha Early']] as [$id, $name, $lvl, $reg, $sid, $sname]) {
            UserUplineLevel::query()->create([
                'ancestor_user_id' => 'DGW2026000001', 'member_user_id' => $id, 'member_user_name' => $name,
                'sponsor_id' => $sid, 'sponsor_name' => $sname, 'level' => $lvl, 'registration_date' => $reg, 'status' => 'Active',
            ]);
        }

        $this->actingAs($this->admin)->get(route('admin.team-level'))
            ->assertOk()
            ->assertSeeInOrder(['S.No.', 'Member', 'Sponsor Name', 'Sponsor ID', 'Level', 'Reg. Date', 'Activation Date'])
            ->assertSee('11 Dec 2026')    // Chetan's activation, read from his account
            ->assertSee('Not activated'); // Bina

        $this->actingAs($this->admin)->get(route('admin.team-level', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()->assertSee('Chetan Late')->assertDontSee('Bina Middle');

        // Level + date filters combine.
        $this->actingAs($this->admin)->get(route('admin.team-level', ['level' => 1, 'from' => '2026-12-01']))
            ->assertOk()->assertSee('No team members found.');
    }

    // 6. Level Income
    public function test_level_income_filters_by_date_range(): void
    {
        foreach ([['2026-11-07', 'Buyer Nov'], ['2026-12-12', 'Buyer Dec']] as [$date, $buyer]) {
            LevelIncome::query()->create([
                'beneficiary_user_id' => 'DGW2026000001', 'beneficiary_name' => 'Root Admin',
                'buyer_user_id' => 'DGW1000000001', 'buyer_name' => $buyer, 'slot_number' => 1, 'slot_code' => '0000001',
                'nft_count' => 1, 'level' => 1, 'rate_percent' => 5, 'amount' => 50, 'status' => 'Pending',
                'ist_achievement_date' => $date, 'achievement_at' => $date.' 10:00:00',
            ]);
        }

        $this->actingAs($this->admin)->get(route('admin.level-income'))->assertOk()
            ->assertSee('Buyer Nov')->assertSee('Buyer Dec')->assertSee('name="from"', false);
        $this->actingAs($this->admin)->get(route('admin.level-income', ['from' => '2026-12-01']))->assertOk()
            ->assertSee('Buyer Dec')->assertDontSee('Buyer Nov');
        $this->actingAs($this->admin)->get(route('admin.level-income', ['to' => '2026-11-30']))->assertOk()
            ->assertSee('Buyer Nov')->assertDontSee('Buyer Dec');
    }

    // 3. Deposits – QR uploads
    public function test_admin_can_upload_upi_and_usdt_qr_codes_members_then_see_them(): void
    {
        $this->startedAt = time() - 1;

        $this->actingAs($this->admin)->get(route('admin.deposits'))
            ->assertOk()->assertSee('Payment Receiving Details')->assertSee('enctype="multipart/form-data"', false);

        $this->actingAs($this->admin)->post(route('admin.deposits.payment-details'), [
            'upi_id' => 'newpay@upi',
            'bep20_address' => '0x1111111111111111111111111111111111111111',
            'upi_qr' => UploadedFile::fake()->image('upi.png', 1200, 1200),
            'bep20_qr' => UploadedFile::fake()->image('usdt.jpg', 600, 600),
        ])->assertRedirect()->assertSessionHas('success');

        $upiPath = Setting::getValue('upi_qr_path');
        $bepPath = Setting::getValue('bep20_qr_path');
        $this->assertStringStartsWith('uploads/payment-qr/upi-qr-', $upiPath);
        $this->assertStringStartsWith('uploads/payment-qr/bep20-qr-', $bepPath);
        $this->assertFileExists(public_path($upiPath));
        [$w, $h] = getimagesize(public_path($upiPath));
        $this->assertSame([900, 900], [$w, $h]); // large uploads are shrunk
        $this->assertSame('newpay@upi', Setting::getValue('upi_id'));

        // Member deposit page shows the new details.
        $member = User::query()->where('user_id', 'DGW1000000001')->first();
        $this->actingAs($member)->get(route('user.deposits'))->assertOk()
            ->assertSee($upiPath)->assertSee($bepPath)->assertSee('newpay@upi')->assertSee('0x1111111111111111111111111111111111111111');

        // Replacing a QR removes the previous uploaded file; leaving a field empty keeps the current QR.
        $this->actingAs($this->admin)->post(route('admin.deposits.payment-details'), [
            'upi_id' => 'newpay@upi', 'bep20_address' => '0x1111111111111111111111111111111111111111',
            'upi_qr' => UploadedFile::fake()->image('upi2.png', 300, 300),
        ])->assertSessionHas('success');
        $this->assertFileDoesNotExist(public_path($upiPath));
        $this->assertSame($bepPath, Setting::getValue('bep20_qr_path'));

        // Ticking "use the generated QR" removes the uploaded USDT image.
        $this->actingAs($this->admin)->post(route('admin.deposits.payment-details'), [
            'upi_id' => 'newpay@upi', 'bep20_address' => '0x1111111111111111111111111111111111111111', 'bep20_qr_auto' => '1',
        ])->assertSessionHas('success');
        $this->assertSame('', Setting::getValue('bep20_qr_path'));
        $this->assertFileDoesNotExist(public_path($bepPath));
        $this->actingAs($member)->get(route('user.deposits'))->assertOk()->assertSee('data:image/svg+xml;base64,', false);
    }

    public function test_usdt_qr_is_generated_from_the_wallet_address_when_none_is_uploaded(): void
    {
        $qr = app(\App\Services\PaymentQrService::class);
        $member = User::query()->where('user_id', 'DGW1000000001')->first();

        // The old default (a non-QR poster image) is ignored in favour of a generated QR.
        Setting::setValue('bep20_qr_path', 'assets/img/deposit-bep20-qr.png');
        Setting::setValue('bep20_address', '0x2222222222222222222222222222222222222222');
        $expected = $qr->svgDataUri('0x2222222222222222222222222222222222222222');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $expected);
        $this->assertStringContainsString('<svg', base64_decode(substr($expected, strlen('data:image/svg+xml;base64,'))));

        $this->actingAs($member)->get(route('user.deposits'))->assertOk()
            ->assertSee($expected, false)->assertDontSee('deposit-bep20-qr.png');
        $this->actingAs($this->admin)->get(route('admin.deposits'))->assertOk()
            ->assertSee($expected, false)->assertSee('Auto-generated from the wallet address');

        // A different address gives a different QR.
        $this->assertNotSame($expected, $qr->svgDataUri('0x3333333333333333333333333333333333333333'));
    }

    public function test_changing_the_address_drops_an_old_uploaded_usdt_qr(): void
    {
        $this->startedAt = time() - 1;
        $this->actingAs($this->admin)->post(route('admin.deposits.payment-details'), [
            'upi_id' => 'pay@upi', 'bep20_address' => '0x1111111111111111111111111111111111111111',
            'bep20_qr' => UploadedFile::fake()->image('usdt.png', 300, 300),
        ])->assertSessionHas('success');
        $uploaded = Setting::getValue('bep20_qr_path');
        $this->assertFileExists(public_path($uploaded));

        // New address, no new image: the stale upload must not be shown any more.
        $this->actingAs($this->admin)->post(route('admin.deposits.payment-details'), [
            'upi_id' => 'pay@upi', 'bep20_address' => '0x4444444444444444444444444444444444444444',
        ])->assertSessionHas('success');
        $this->assertSame('', Setting::getValue('bep20_qr_path'));
        $this->assertFileDoesNotExist(public_path($uploaded));

        $member = User::query()->where('user_id', 'DGW1000000001')->first();
        $this->actingAs($member)->get(route('user.deposits'))->assertOk()
            ->assertSee(app(\App\Services\PaymentQrService::class)->svgDataUri('0x4444444444444444444444444444444444444444'), false);
    }

    public function test_payment_details_reject_bad_address_and_non_images(): void
    {
        $before = Setting::getValue('upi_qr_path');

        $this->actingAs($this->admin)->post(route('admin.deposits.payment-details'), [
            'upi_id' => 'x@upi', 'bep20_address' => 'not-an-address',
        ])->assertSessionHasErrors('bep20_address');

        $this->actingAs($this->admin)->post(route('admin.deposits.payment-details'), [
            'upi_id' => 'x@upi', 'bep20_address' => '0x1111111111111111111111111111111111111111',
            'upi_qr' => UploadedFile::fake()->create('virus.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('upi_qr');

        $this->assertSame($before, Setting::getValue('upi_qr_path'));
    }

    // 3. Deposits – Approve / Reject through the admin screen
    public function test_ewallet_ledger_shows_admin_income_and_available_balance(): void
    {
        $this->admin->forceFill(['ewallet_balance' => 1234.50])->save();
        foreach ([['Paid', 100], ['Pending', 40], ['Locked', 10]] as [$status, $amt]) {
            LevelIncome::query()->create([
                'beneficiary_user_id' => 'DGW2026000001', 'beneficiary_name' => 'Root Admin',
                'buyer_user_id' => 'DGW1000000001', 'buyer_name' => 'Asha Early', 'slot_number' => 1, 'slot_code' => '0000001',
                'nft_count' => 1, 'level' => 1, 'rate_percent' => 5, 'amount' => $amt, 'status' => $status,
                'ist_achievement_date' => '2026-12-10', 'achievement_at' => '2026-12-10 10:00:00',
            ]);
        }
        // Someone else's level income is not admin income.
        LevelIncome::query()->create([
            'beneficiary_user_id' => 'DGW1000000001', 'beneficiary_name' => 'Asha Early',
            'buyer_user_id' => 'DGW1000000003', 'buyer_name' => 'Chetan Late', 'slot_number' => 1, 'slot_code' => '0000001',
            'nft_count' => 1, 'level' => 1, 'rate_percent' => 5, 'amount' => 999, 'status' => 'Paid',
            'ist_achievement_date' => '2026-12-10', 'achievement_at' => '2026-12-10 10:00:00',
        ]);
        foreach ([['Success', 25], ['Pending', 50], ['Rejected', 70]] as [$status, $fee]) {
            \App\Models\Withdrawal::query()->create([
                'user_id' => 'DGW1000000001', 'member_name' => 'Asha Early', 'amount' => $fee * 20,
                'service_charge_rate' => 5, 'service_charge' => $fee, 'net_amount' => $fee * 19,
                'kyc_snapshot' => [], 'status' => $status, 'requested_at' => now(),
            ]);
        }

        $this->actingAs($this->admin)->get(route('admin.ewallet'))->assertOk()
            ->assertSee('Admin Income &amp; Balance', false)
            ->assertSeeInOrder(['Admin Available Balance', '₹1,234.50'])
            ->assertSeeInOrder(['Admin Level Income', '₹150.00', 'Released ₹100.00', 'Pending ₹50.00'])
            ->assertSeeInOrder(['Withdrawal Fee Income', '₹25.00', '1 approved withdrawal'])
            ->assertSeeInOrder(['Total Admin Income', '₹175.00'])
            ->assertSee(route('admin.ewallet', ['q' => 'DGW2026000001']), false)
            ->assertSee('Global E-Wallet Ledger');
    }

    public function test_admin_approve_and_reject_buttons_work_end_to_end(): void
    {
        $svc = app(DepositWithdrawalService::class);
        $member = User::query()->where('user_id', 'DGW1000000001')->first();
        $start = (float) $member->ewallet_balance;

        $ok = $svc->submitDeposit($member->user_id, 'UPI', 'UTR-APPROVE-1', 1500);
        $bad = $svc->submitDeposit($member->user_id, 'UPI', 'UTR-REJECT-1', 900);

        $this->actingAs($this->admin)->get(route('admin.deposits', ['status' => 'Pending']))
            ->assertOk()->assertSee('UTR-APPROVE-1')->assertSee('value="approve"', false)->assertSee('value="reject"', false);

        $this->actingAs($this->admin)->post(route('admin.deposits.review', $ok), ['decision' => 'approve', 'admin_remark' => 'Checked'])
            ->assertRedirect()->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.deposits.review', $bad), ['decision' => 'reject'])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame('Success', $ok->fresh()->status);
        $this->assertSame('Checked', $ok->fresh()->admin_remark);
        $this->assertSame('Rejected', $bad->fresh()->status);
        $this->assertEquals($start + 1500, (float) $member->fresh()->ewallet_balance); // only the approved one credited

        // A reviewed deposit cannot be approved again (no double credit).
        $this->actingAs($this->admin)->post(route('admin.deposits.review', $bad), ['decision' => 'approve'])->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.deposits.review', $ok), ['decision' => 'approve'])->assertSessionHas('error');
        $this->assertEquals($start + 1500, (float) $member->fresh()->ewallet_balance);
        $this->assertSame(1, Deposit::query()->where('status', 'Success')->count());
    }

    public function test_p2p_history_shows_the_other_members_name_and_id(): void
    {
        User::query()->where('user_id', 'DGW1000000001')->update(['ewallet_balance' => 1000]);
        $asha = User::query()->where('user_id', 'DGW1000000001')->first();
        $this->actingAs($asha)->post(route('user.ewallet.transfer'), ['recipient_user_id' => 'DGW1000000003', 'amount' => 250])->assertSessionHas('success');

        $this->actingAs($asha->fresh())->get(route('user.ewallet'))->assertOk()
            ->assertSee('Sent To / Received From')->assertSeeInOrder(['Sent to', 'Chetan Late', 'DGW1000000003'], false);
        $chetan = User::query()->where('user_id', 'DGW1000000003')->first();
        $this->actingAs($chetan)->get(route('user.ewallet'))->assertOk()
            ->assertSeeInOrder(['Received from', 'Asha Early', 'DGW1000000001'], false);
        $this->actingAs($this->admin)->get(route('admin.ewallet'))->assertOk()
            ->assertSee('Sent To / Received From')->assertSee('Received from')->assertSee('Sent to');
    }
}
