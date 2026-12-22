<?php

namespace Tests\Feature;

use App\Models\LevelIncome;
use App\Models\MaturityPayout;
use App\Models\NftSlot;
use App\Models\RewardClaim;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingWindowService;
use App\Services\NftPurchaseService;
use App\Services\RegistrationService;
use App\Services\SlotMaturityService;
use Carbon\Carbon;
use Database\Seeders\SettingsAndRewardsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NftSlotMaturityAndLevelIncomeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);

        $this->admin = User::query()->create([
            'user_id' => 'DGW2026000001',
            'user_name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('Test-Admin-1'),
            'role' => 'admin',
            'ewallet_balance' => 1000000.00,
            'status' => 'Active',
        ]);
    }

    public function test_booking_is_open_all_day_and_day_turns_over_at_9am(): void
    {
        $svc = app(BookingWindowService::class);

        // 08:30 AM IST used to be the locked gap; now booking is open around the clock.
        foreach ([[12, 8, 30], [12, 8, 1], [12, 8, 59], [12, 9, 0], [12, 23, 59], [13, 3, 0]] as [$d, $h, $m]) {
            $this->assertTrue($svc->status(Carbon::create(2026, 12, $d, $h, $m, 0, 'Asia/Kolkata'))['is_open'], "{$h}:{$m}");
        }

        // The booking day runs 09:00 AM to the next 09:00 AM; the countdown targets the next 09:00 AM.
        $s = $svc->status(Carbon::create(2026, 12, 12, 8, 30, 0, 'Asia/Kolkata'));
        $this->assertSame(['2026-12-11 09:00', '2026-12-12 09:00', 1800], [$s['open_at']->format('Y-m-d H:i'), $s['next_release_at']->format('Y-m-d H:i'), $s['seconds_remaining']]);
        $s = $svc->status(Carbon::create(2026, 12, 12, 9, 0, 0, 'Asia/Kolkata'));
        $this->assertSame(['2026-12-12 09:00', '2026-12-13 09:00', 86400], [$s['open_at']->format('Y-m-d H:i'), $s['next_release_at']->format('Y-m-d H:i'), $s['seconds_remaining']]);
    }

    public function test_slot_s_plus_3_sellout_triggers_110_percent_maturity_and_rollover_level_income(): void
    {
        $reg = app(RegistrationService::class);
        $slotSvc = app(SlotMaturityService::class);
        $buySvc = app(NftPurchaseService::class);

        // Sponsor L1 above Buyer
        $sponsor = $reg->register([
            'sponsor_id' => $this->admin->user_id,
            'user_name' => 'Sponsor One',
            'email' => 's1@example.com',
            'contact' => '9000000011',
            'password' => 'Pass@123',
        ]);
        $sponsor->update(['ewallet_balance' => 50000.00, 'status' => 'Active', 'activation_date' => '2026-12-01']);

        $buyer = $reg->register([
            'sponsor_id' => $sponsor->user_id,
            'user_name' => 'Buyer One',
            'email' => 'b1@example.com',
            'contact' => '9000000012',
            'password' => 'Pass@123',
        ]);
        $buyer->update(['ewallet_balance' => 50000.00]);

        // Release Slots 1..4 (each has capacity 10 except Slot 4 = 12)
        $slotSvc->releaseSlots(4, 'manual', $this->admin->user_id);

        $day1 = Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Kolkata');
        $day2 = Carbon::create(2026, 12, 11, 10, 0, 0, 'Asia/Kolkata');

        // Day 1: Buyer buys 5 NFTs in Slot 1 -> Sponsor did NOT buy on Day 1!
        // Sponsor already has 1 active direct? Buying activates buyer, so Sponsor gets 2% of 5000 = ₹100 as LOCKED (Rollover)
        $buySvc->buy($buyer->user_id, 1, 5, $day1);
        $lockedIncome = LevelIncome::query()
            ->where('beneficiary_user_id', $sponsor->user_id)
            ->where('buyer_user_id', $buyer->user_id)
            ->firstOrFail();
        $this->assertEquals(100.00, (float) $lockedIncome->amount);
        $this->assertEquals('Locked', $lockedIncome->status);
        $this->assertNull($lockedIncome->bound_maturity_slot);

        // Fill remaining 5 of Slot 1 with Admin
        $buySvc->buy($this->admin->user_id, 1, 5, $day1);
        $this->assertEquals('Sold Out', NftSlot::where('slot_number', 1)->value('status'));

        // Day 2: Sponsor buys 1 NFT in Slot 2 -> Locked ₹100 rolls over & binds to Slot 2's Maturity (Slot 5 = 2+3)
        $buySvc->buy($sponsor->user_id, 2, 1, $day2);
        $lockedIncome->refresh();
        $this->assertEquals('Pending', $lockedIncome->status);
        $this->assertEquals(5, $lockedIncome->bound_maturity_slot);

        // Admin fills Slot 2 (9 left), Slot 3 (10), Slot 4 (12 -> triggers Slot 1 maturity)
        $buySvc->buy($this->admin->user_id, 2, 5, $day2);
        $buySvc->buy($this->admin->user_id, 2, 4, $day2);
        $buySvc->buy($this->admin->user_id, 3, 5, $day2);
        $buySvc->buy($this->admin->user_id, 3, 5, $day2);
        $buySvc->buy($this->admin->user_id, 4, 5, $day2);
        $buySvc->buy($this->admin->user_id, 4, 5, $day2);
        $buySvc->buy($this->admin->user_id, 4, 2, $day2); // Slot 4 sold out -> matures Slot 1!

        $buyerPayout = MaturityPayout::query()
            ->where('user_id', $buyer->user_id)
            ->where('origin_slot_number', 1)
            ->firstOrFail();
        $this->assertEquals(5000.00, (float) $buyerPayout->principal_amount);
        $this->assertEquals(500.00, (float) $buyerPayout->self_bonus_amount);
        // Buyer balance: 50000 - 5000 + 5500 = 50500
        $this->assertEquals(50500.00, (float) $buyer->fresh()->ewallet_balance);

        // Now release & fill Slot 5 -> matures Slot 2 (releases Sponsor's 110% = 1100 + rolled-over ₹100 Level Income!)
        $slotSvc->releaseSlots(1, 'manual', $this->admin->user_id);
        $sponsorBalanceBeforeSlot5 = (float) $sponsor->fresh()->ewallet_balance; // 50000 - 1000 = 49000
        $buySvc->buy($this->admin->user_id, 5, 5, $day2);
        $buySvc->buy($this->admin->user_id, 5, 5, $day2);
        $buySvc->buy($this->admin->user_id, 5, 2, $day2); // Slot 5 sold out (12 NFTs) -> matures Slot 2!

        $sponsorPayout = MaturityPayout::query()
            ->where('user_id', $sponsor->user_id)
            ->where('origin_slot_number', 2)
            ->firstOrFail();
        $this->assertEquals(100.00, (float) $sponsorPayout->level_income_released);
        $this->assertEquals('Paid', $lockedIncome->fresh()->status);
        $this->assertEquals($sponsorBalanceBeforeSlot5 + 1100.00 + 100.00, (float) $sponsor->fresh()->ewallet_balance);
    }

    public function test_rewards_require_5_active_directs_and_release_with_maturity(): void
    {
        Setting::setValue('nft_price', 20000); // Quick volume milestone test: 5 x 20,000 = ₹1,00,000!
        Setting::setValue('max_nft_per_buy', 5);
        $reg = app(RegistrationService::class);
        $slotSvc = app(SlotMaturityService::class);
        $buySvc = app(NftPurchaseService::class);

        $leader = $reg->register([
            'sponsor_id' => $this->admin->user_id,
            'user_name' => 'Reward Leader',
            'email' => 'leader@example.com',
            'contact' => '9888888881',
            'password' => 'Pass@123',
        ]);
        $leader->update(['ewallet_balance' => 100000.00]);

        $slotSvc->releaseSlots(4, 'manual', $this->admin->user_id);
        $now = Carbon::create(2026, 12, 12, 11, 0, 0, 'Asia/Kolkata');

        // Leader buys 1 NFT in Slot 1
        $buySvc->buy($leader->user_id, 1, 1, $now);

        // 5 Direct referrals each buy ₹20,000 (1 NFT each) -> total direct volume = ₹1,00,000!
        for ($i = 1; $i <= 5; $i++) {
            $d = $reg->register([
                'sponsor_id' => $leader->user_id,
                'user_name' => "Direct {$i}",
                'email' => "d{$i}@example.com",
                'contact' => "988888889{$i}",
                'password' => 'Pass@123',
            ]);
            $d->update(['ewallet_balance' => 50000.00]);
            $buySvc->buy($d->user_id, 1, 1, $now);
        }

        // Milestone 1 (₹1,00,000 -> ₹800 reward) should be Earned & Held until Leader's NFT matures
        $claim = RewardClaim::query()->where('user_id', $leader->user_id)->firstOrFail();
        $this->assertEquals(800.00, (float) $claim->reward_amount);
        $this->assertEquals('Held', $claim->status);
    }

    public function test_member_can_buy_during_the_old_8am_lock(): void
    {
        $slotSvc = app(SlotMaturityService::class);
        $buySvc = app(NftPurchaseService::class);
        $slotSvc->releaseSlots(1, 'manual', $this->admin->user_id);

        $buySvc->buy($this->admin->user_id, 1, 1, Carbon::create(2026, 12, 12, 8, 30, 0, 'Asia/Kolkata'));
        $this->assertEquals(1, (int) NftSlot::where('slot_number', 1)->value('sold_nfts'));
    }

    public function test_unsold_slot_stays_open_and_sold_out_slot_is_replaced_at_the_next_9am(): void
    {
        $slotSvc = app(SlotMaturityService::class);
        $buySvc = app(NftPurchaseService::class);
        $ist = fn ($d, $h, $m = 0) => Carbon::create(2026, 12, $d, $h, $m, 0, 'Asia/Kolkata');
        $slotSvc->releaseSlots(1, 'manual', $this->admin->user_id, $ist(10, 9));

        // Not sold out: no new slot at the next 9 AMs; the same slot stays open.
        $this->assertNull($slotSvc->ensureDailySlotOpened($ist(11, 9)));
        $this->assertNull($slotSvc->ensureDailySlotOpened($ist(12, 9, 30)));
        $this->assertSame(['Open'], NftSlot::query()->pluck('status')->all());

        // Sold out at 2 PM: nothing new the same day, the new slot opens at 9 AM the next day.
        $left = fn () => NftSlot::where('slot_number', 1)->value('total_nfts') - NftSlot::where('slot_number', 1)->value('sold_nfts');
        while ($left() > 0) {
            $buySvc->buy($this->admin->user_id, 1, min(5, $left()), $ist(12, 14), true);
        }
        $this->assertSame('Sold Out', NftSlot::where('slot_number', 1)->value('status'));
        $this->assertNull($slotSvc->ensureDailySlotOpened($ist(12, 18)));
        $this->assertNull($slotSvc->ensureDailySlotOpened($ist(13, 8, 59)));
        $slot2 = $slotSvc->ensureDailySlotOpened($ist(13, 9));
        $this->assertSame(2, $slot2?->slot_number);
        $this->assertNull($slotSvc->ensureDailySlotOpened($ist(13, 9, 1))); // only one per day
        $this->assertSame(1, NftSlot::where('status', 'Open')->count());
    }

    public function test_max_is_per_purchase_and_member_can_buy_again_same_day(): void
    {
        Setting::setValue('max_nft_per_buy', 5);
        $reg = app(RegistrationService::class);
        $slotSvc = app(SlotMaturityService::class);
        $buySvc = app(NftPurchaseService::class);

        $member = $reg->register([
            'sponsor_id' => $this->admin->user_id,
            'user_name' => 'Limit Tester',
            'email' => 'limit@example.com',
            'contact' => '9777777771',
            'password' => 'Pass@123',
        ]);
        $member->update(['ewallet_balance' => 50000.00]);

        $slotSvc->releaseSlots(2, 'manual', $this->admin->user_id);
        $day1 = Carbon::create(2026, 12, 12, 11, 0, 0, 'Asia/Kolkata');

        // Admin limit 1 per purchase: buying 1 at 11:00 and again 10 minutes later is allowed (no daily cap).
        \App\Models\Setting::setValue('max_nft_per_buy', 1);
        $buySvc->buy($member->user_id, 1, 1, $day1);
        $buySvc->buy($member->user_id, 1, 1, $day1->copy()->addMinutes(10));
        $buySvc->buy($member->user_id, 1, 1, $day1->copy()->addMinutes(20));
        $this->assertEquals(3, $buySvc->countPurchasedInWindow($member->user_id, $day1));

        // But 2 in one purchase is over the limit.
        try {
            $buySvc->buy($member->user_id, 1, 2, $day1->copy()->addMinutes(30));
            $this->fail('Expected DomainException when buying more than the per-purchase maximum.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('You can buy 1 NFT per purchase', $e->getMessage());
        }

        // Admin raises the limit to 3: up to 3 at a time, and again later the same day.
        \App\Models\Setting::setValue('max_nft_per_buy', 3);
        $buySvc->buy($member->user_id, 1, 3, $day1->copy()->addMinutes(40));
        $buySvc->buy($member->user_id, 2, 3, $day1->copy()->addMinutes(50));
        $this->assertEquals(9, $buySvc->countPurchasedInWindow($member->user_id, $day1));
        try {
            $buySvc->buy($member->user_id, 2, 4, $day1->copy()->addMinutes(60));
            $this->fail('Expected DomainException for 4 NFTs with a limit of 3.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('1 to 3 NFTs per purchase', $e->getMessage());
        }
    }

    public function test_buy_page_offers_admin_max_per_purchase_even_after_buying_today(): void
    {
        $reg = app(RegistrationService::class);
        $slotSvc = app(SlotMaturityService::class);
        $member = $reg->register([
            'sponsor_id' => $this->admin->user_id, 'user_name' => 'Repeat Buyer', 'email' => 'repeat@example.com',
            'contact' => '9777777772', 'password' => 'Pass@123',
        ]);
        $member->update(['ewallet_balance' => 50000.00, 'status' => 'Active']);
        $slotSvc->releaseSlots(1, 'manual', $this->admin->user_id);
        \App\Models\Setting::setValue('max_nft_per_buy', 1);
        $this->travelTo(Carbon::create(2026, 12, 12, 9, 0, 0, 'Asia/Kolkata'));

        foreach ([0, 10] as $minutes) {
            $this->travelTo(Carbon::create(2026, 12, 12, 9, $minutes, 0, 'Asia/Kolkata'));
            $page = $this->actingAs($member->fresh())->get(route('user.buy-nft'))->assertOk()
                ->assertSee('max 1 per purchase')->assertSee('Buy NFT Now')->assertDontSee("today's maximum purchase limit");
            $this->assertStringNotContainsString('<option value="2">', $page->getContent());
            $this->actingAs($member->fresh())->post(route('user.buy-nft.store'), ['slot_number' => 1, 'quantity' => 1])
                ->assertSessionHas('success');
        }
        $this->actingAs($member->fresh())->post(route('user.buy-nft.store'), ['slot_number' => 1, 'quantity' => 2])
            ->assertSessionHasErrors('quantity');
        $this->assertEquals(2, \App\Models\NftPurchase::query()->where('user_id', $member->user_id)->count());

        \App\Models\Setting::setValue('max_nft_per_buy', 4);
        $page = $this->actingAs($member->fresh())->get(route('user.buy-nft'))->assertOk()->assertSee('max 4 per purchase');
        $this->assertStringContainsString('<option value="4">', $page->getContent());
    }

    public function test_next_slot_opens_automatically_at_9am_ist_only_with_3_day_capacity_schedule(): void
    {
        Setting::setValue('auto_release_next_slot', '1');
        Setting::setValue('max_nft_per_buy', 10);
        $slotSvc = app(SlotMaturityService::class);
        $buySvc = app(NftPurchaseService::class);

        // Release Slot 1 at 09:00 AM IST on Dec 12 (capacity 10)
        $day1Open = Carbon::create(2026, 12, 12, 9, 0, 0, 'Asia/Kolkata');
        $slotSvc->releaseSlots(1, 'manual', $this->admin->user_id, $day1Open);

        // Admin sells out Slot 1 mid-day at 11:30 AM IST -> Slot 2 must NOT open mid-day
        $midDay = Carbon::create(2026, 12, 12, 11, 30, 0, 'Asia/Kolkata');
        $buySvc->buy($this->admin->user_id, 1, 10, $midDay);
        $this->assertEquals('Sold Out', NftSlot::where('slot_number', 1)->value('status'));
        $this->assertNull($slotSvc->ensureDailySlotOpened($midDay->copy()->addMinutes(5)));
        $this->assertNull(NftSlot::where('slot_number', 2)->first());

        // Closed gap (08:30 AM IST next morning) -> must NOT open yet
        $before9Am = Carbon::create(2026, 12, 13, 8, 30, 0, 'Asia/Kolkata');
        $this->assertNull($slotSvc->ensureDailySlotOpened($before9Am));
        $this->assertNull(NftSlot::where('slot_number', 2)->first());

        // Exactly at 09:00 AM IST on Dec 13 -> Slot 2 opens automatically!
        $at9Am = Carbon::create(2026, 12, 13, 9, 0, 0, 'Asia/Kolkata');
        $slot2 = $slotSvc->ensureDailySlotOpened($at9Am);
        $this->assertNotNull($slot2);
        $this->assertEquals(2, $slot2->slot_number);
        $this->assertEquals('Open', $slot2->status);
        $this->assertEquals('auto', $slot2->release_mode);
        $this->assertEquals(10, $slot2->total_nfts);

        // Verify 3-day / 3-slot capacity progression (Slots 1-3=10, 4-6=12, 7-9=15, 10-12=18)
        $this->assertEquals(10, $slotSvc->scheduledCapacityForSlot(1));
        $this->assertEquals(10, $slotSvc->scheduledCapacityForSlot(3));
        $this->assertEquals(12, $slotSvc->scheduledCapacityForSlot(4));
        $this->assertEquals(15, $slotSvc->scheduledCapacityForSlot(7));
        $this->assertEquals(18, $slotSvc->scheduledCapacityForSlot(10));
    }
}
