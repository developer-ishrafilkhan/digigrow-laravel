<?php

namespace Tests\Feature;

use App\Models\LevelIncome;
use App\Models\MaturityPayout;
use App\Models\NftPurchase;
use App\Models\NftSlot;
use App\Models\User;
use App\Services\NftPurchaseService;
use App\Services\RegistrationService;
use Carbon\Carbon;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Every upline earns level income on every purchase, whatever their active directs are at that moment.
 * The plan's Level Open Target (1 direct = L1, 2 = L2-3, 3 = L4-7, 4 = L8-21) is applied at payout:
 * income of a level that is not open yet waits and is paid with a later maturity once it opens.
 */
class LevelIncomeAllUplinesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Carbon $at;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);
        \App\Models\Setting::setValue('max_nft_per_buy', 5);
        $this->admin = User::query()->create([
            'user_id' => 'DGW2026000001', 'user_name' => 'Admin', 'email' => 'admin@example.com',
            'password' => Hash::make('Test-Admin-1'), 'role' => 'admin', 'status' => 'Active',
        ]);
        $this->at = Carbon::create(2026, 12, 14, 12, 0, 0, 'Asia/Kolkata');
        $this->travelTo($this->at);
    }

    private function member(string $name, string $sponsor): User
    {
        $u = app(RegistrationService::class)->register([
            'sponsor_id' => $sponsor, 'user_name' => $name, 'email' => strtolower(str_replace(' ', '', $name)).'@example.com',
            'contact' => '9000000000', 'password' => 'Pass@123',
        ]);
        $u->update(['ewallet_balance' => 10000]);

        return $u->fresh();
    }

    private function slot(int $n, int $cap): void
    {
        NftSlot::query()->create(['slot_number' => $n, 'slot_code' => str_pad((string) $n, 7, '0', STR_PAD_LEFT), 'total_nfts' => $cap, 'status' => 'Open', 'released_at' => now()]);
    }

    private function buy(User $u, int $slot): NftPurchase
    {
        $this->at = $this->at->copy()->addMinutes(2);

        return app(NftPurchaseService::class)->buy($u->user_id, $slot, 1, $this->at, true)['purchases']->first();
    }

    private function income(User $ben, NftPurchase $p): ?LevelIncome
    {
        return LevelIncome::query()->where('beneficiary_user_id', $ben->user_id)->where('nft_purchase_id', $p->id)->first();
    }

    public function test_every_upline_earns_and_a_closed_level_is_paid_once_it_opens(): void
    {
        // admin -> Member A -> Member C -> Member D ; Member A's 2nd direct Member E buys only later.
        $memberA = $this->member('Member A', $this->admin->user_id);
        $memberC = $this->member('Member C', $memberA->user_id);
        $memberD = $this->member('Member D', $memberC->user_id);
        $memberE = $this->member('Member E', $memberA->user_id);
        $fillers = collect(range(1, 6))->map(fn ($i) => $this->member("Filler $i", $this->admin->user_id));

        $this->slot(1, 2);
        $this->buy($memberA, 1);
        $p = $this->buy($memberD, 1); // Member A has 0 active directs now (Member C has not bought), Member C has 1 (Member D)

        // Every upline gets the calculated amount, visible straight away.
        $l1 = $this->income($memberC, $p);
        $l2 = $this->income($memberA, $p);
        $l3 = $this->income($this->admin, $p);
        $this->assertSame([1, '20.00'], [(int) $l1->level, (string) $l1->amount]);
        $this->assertSame([2, '10.00', 'Pending', 4], [(int) $l2->level, (string) $l2->amount, $l2->status, (int) $l2->bound_maturity_slot]);
        $this->assertSame([3, '5.00'], [(int) $l3->level, (string) $l3->amount]);
        $this->assertSame('10.00', (string) $memberA->fresh()->level_income_total);

        // Her page shows it, and says the level is not open yet.
        $this->actingAs($memberA->fresh())->get(route('user.level-income'))->assertOk()
            ->assertSee('Member D')->assertSee('₹10.00')
            ->assertSee('Level not open yet · needs 2 active directs (you have 0)');

        // Slot 4 sells out -> slot 1 matures. Member A still has 0 active directs -> her L2 income is not paid yet.
        foreach ([2, 3, 4] as $i => $n) {
            $this->slot($n, 1);
            $this->buy($fillers[$i], $n);
        }
        $payout = MaturityPayout::query()->where('user_id', $memberA->user_id)->where('maturity_slot_number', 4)->firstOrFail();
        $this->assertSame(['1100.00', '0.00'], [(string) $payout->total_credited, (string) $payout->level_income_released]);
        $l2->refresh();
        $this->assertSame(['Locked', null], [$l2->status, $l2->bound_maturity_slot], 'closed level waits for the next maturity');

        // Member C and Member E buy -> Member A has 2 active directs; her next NFT carries the waiting income.
        $this->slot(5, 3);
        $this->buy($memberC, 5);
        $this->buy($memberE, 5);
        $this->buy($memberA, 5);
        $this->assertSame(['Pending', 8], [$l2->fresh()->status, (int) $l2->fresh()->bound_maturity_slot]);

        foreach ([6, 7, 8] as $i => $n) {
            $this->slot($n, 1);
            $this->buy($fillers[3 + $i], $n);
        }
        $payout = MaturityPayout::query()->where('user_id', $memberA->user_id)->where('maturity_slot_number', 8)->firstOrFail();
        $this->assertSame('Paid', $l2->fresh()->status);
        $this->assertGreaterThanOrEqual(10.0, (float) $payout->level_income_released);
    }

    public function test_backfill_creates_missed_income_once(): void
    {
        $memberA = $this->member('Member A', $this->admin->user_id);
        $memberC = $this->member('Member C', $memberA->user_id);
        $memberD = $this->member('Member D', $memberC->user_id);
        $this->slot(1, 10);
        $this->buy($memberA, 1);
        $p = $this->buy($memberD, 1);

        // Simulate the old behaviour: Member A's L2 row was never created.
        $old = $this->income($memberA, $p);
        $old->delete();
        User::query()->whereKey($memberA->id)->update(['level_income_total' => 0]);

        $migration = require database_path('migrations/2026_12_14_000002_backfill_missed_level_incomes.php');
        $migration->up();
        $migration->up(); // running again must not duplicate

        $rows = LevelIncome::query()->where('beneficiary_user_id', $memberA->user_id)->where('nft_purchase_id', $p->id)->get();
        $this->assertCount(1, $rows);
        $this->assertSame([2, '10.00', 'Pending', 4], [(int) $rows[0]->level, (string) $rows[0]->amount, $rows[0]->status, (int) $rows[0]->bound_maturity_slot]);
        $this->assertSame('10.00', (string) $memberA->fresh()->level_income_total);
        $this->assertSame(3, LevelIncome::query()->where('nft_purchase_id', $p->id)->count());
    }

    public function test_income_matures_with_the_uplines_nft_of_the_same_slot_when_two_slots_sell_on_one_day(): void
    {
        $memberA = $this->member('Member A', $this->admin->user_id);
        $memberF = $this->member('Member F', $memberA->user_id);
        $memberB = $this->member('Member B', $memberA->user_id);
        $this->slot(8, 10);
        $this->slot(9, 10);

        $this->buy($memberA, 8);
        $slot8 = $this->buy($memberF, 8);
        $early = $this->buy($memberB, 9);   // before Member A has a Slot 9 NFT
        $this->assertSame(11, (int) $this->income($memberA, $early)->bound_maturity_slot);

        $own9 = $this->buy($memberA, 9);
        $late = $this->buy($memberF, 9);    // after it

        $this->assertSame(11, (int) $this->income($memberA, $slot8)->bound_maturity_slot);
        foreach ([$early, $late] as $p) {
            $this->assertSame(12, (int) $this->income($memberA, $p)->bound_maturity_slot);
            $this->assertSame($own9->id, (int) $this->income($memberA, $p)->bound_purchase_id);
        }
    }
}
