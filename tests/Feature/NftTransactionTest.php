<?php

namespace Tests\Feature;

use App\Models\LevelIncome;
use App\Models\MaturityAllocation;
use App\Models\MaturityPayout;
use App\Models\NftPurchase;
use App\Models\NftSlot;
use App\Models\Setting;
use App\Models\User;
use App\Services\NftPurchaseService;
use App\Services\RegistrationService;
use App\Services\SlotMaturityService;
use Carbon\Carbon;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NftTransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);
        Setting::setValue('max_nft_per_buy', 5);
        $this->admin = User::query()->create([
            'user_id' => 'DGW2026000001', 'user_name' => 'Admin', 'email' => 'admin@example.com',
            'password' => Hash::make('x'), 'role' => 'admin', 'status' => 'Active', 'ewallet_balance' => 1000000,
        ]);
    }

    private function member(string $email): User
    {
        $m = app(RegistrationService::class)->register([
            'sponsor_id' => 'DGW2026000001', 'user_name' => 'Buyer '.$email, 'email' => $email, 'contact' => '9999999999', 'password' => 'Pass@123',
        ]);
        $m->update(['ewallet_balance' => 100000]);

        return $m->fresh();
    }

    public function test_buying_five_at_once_is_one_transaction_everywhere(): void
    {
        $at = Carbon::create(2026, 12, 14, 10, 0, 0, 'Asia/Kolkata');
        $this->travelTo($at);
        app(SlotMaturityService::class)->releaseSlots(1, 'manual', 'DGW2026000001');
        $m = $this->member('five@example.com');

        app(NftPurchaseService::class)->buy($m->user_id, 1, 5, $at);
        app(NftPurchaseService::class)->buy($m->user_id, 1, 2, $at->copy()->addMinutes(10));

        $rows = NftPurchase::query()->where('user_id', $m->user_id)->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame([[5, '#1–#5', '5000.00', '500.00'], [2, '#6–#7', '2000.00', '200.00']],
            $rows->map(fn ($r) => [$r->quantity, $r->nft_range, (string) $r->total_amount, (string) $r->self_bonus_amount])->all());
        $this->assertSame(7, NftSlot::query()->where('slot_number', 1)->value('sold_nfts'));
        $this->assertSame(7, app(NftPurchaseService::class)->countPurchasedInWindow($m->user_id, $at->copy()->addMinutes(11)));

        // One wallet debit per transaction.
        $this->assertSame(2, DB::table('ewallet_transactions')->where('user_id', $m->user_id)->where('type', 'NFT Purchase')->count());

        // History pages and dashboard show one row per transaction with the quantity.
        $this->actingAs($m)->get(route('user.nft-history'))->assertOk()
            ->assertSeeInOrder(['2', '#6–#7', '₹2,000.00', '5', '#1–#5', '₹5,000.00'], false);
        $this->actingAs($m)->get(route('user.nft-history'))->assertOk()
            ->assertSeeInOrder(['S.No.', 'Slot No.', 'NFTs', 'Amount', 'NFT Purchase Date', 'Maturity Slot', 'Maturity Bonus (10%)', 'Total Return (110%)', 'Status'], false)
            ->assertDontSee('<th>Level Income</th>', false)->assertDontSee('<th>Rewards</th>', false);
        $this->actingAs($m)->get(route('user.dashboard'))->assertOk()
            ->assertSeeInOrder(['2 NFTs', '#6–#7'], false)->assertDontSee('#1–#5');
        $this->actingAs($this->admin)->get(route('admin.nft-history'))->assertOk()->assertSee('#1–#5')->assertSee('#6–#7');
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_maturity_pays_all_nfts_of_a_multi_nft_transaction(): void
    {
        $at = Carbon::create(2026, 12, 14, 10, 0, 0, 'Asia/Kolkata');
        $this->travelTo($at);
        $slots = app(SlotMaturityService::class);
        $buy = app(NftPurchaseService::class);
        $slots->releaseSlots(4, 'manual', 'DGW2026000001');
        $m = $this->member('mature@example.com');
        $before = (float) $m->ewallet_balance;

        $buy->buy($m->user_id, 1, 3, $at);
        // Fill slot 1, then sell out slots 2-4 (slot 4 sell-out matures slot 1).
        foreach ([1, 2, 3, 4] as $slotNo) {
            while (($left = NftSlot::query()->where('slot_number', $slotNo)->value('total_nfts') - NftSlot::query()->where('slot_number', $slotNo)->value('sold_nfts')) > 0) {
                $buy->buy('DGW2026000001', $slotNo, min(5, $left), $at, true);
            }
        }

        $payout = MaturityPayout::query()->where('user_id', $m->user_id)->sole();
        $this->assertSame(3, (int) $payout->nft_count);
        $this->assertSame('3000.00', (string) $payout->principal_amount);
        $this->assertSame('300.00', (string) $payout->self_bonus_amount);
        $this->assertSame('Matured', NftPurchase::query()->where('user_id', $m->user_id)->value('status'));
        $this->assertEqualsWithDelta($before - 3000 + 3300, (float) $m->fresh()->ewallet_balance, 0.001);

        // Pay/Receive shares add up to exactly what the member got back.
        $this->assertEqualsWithDelta(3300.0, (float) MaturityAllocation::query()->where('maturity_payout_id', $payout->id)->sum('amount'), 0.001);
    }

    public function test_migration_merges_old_per_nft_rows_into_one_transaction(): void
    {
        $m = $this->member('legacy@example.com');
        $row = fn (int $idx, string $at, string $status = 'Active') => NftPurchase::query()->create([
            'user_id' => $m->user_id, 'user_name' => $m->user_name, 'slot_number' => 1, 'slot_code' => '0000001',
            'nft_index' => $idx, 'quantity' => 1, 'unit_price' => 1000, 'total_amount' => 1000, 'self_bonus_amount' => 100,
            'maturity_slot_number' => 4, 'status' => $status, 'ist_purchase_date' => '2026-12-14', 'purchased_at' => $at,
        ]);
        // Old style: a 3-NFT purchase saved as 3 rows, then a separate single purchase.
        $a = $row(1, '2026-12-14 09:15:00');
        $b = $row(2, '2026-12-14 09:15:00');
        $c = $row(3, '2026-12-14 09:15:00');
        $d = $row(4, '2026-12-14 09:30:00');
        $income = LevelIncome::query()->create([
            'beneficiary_user_id' => 'DGW2026000001', 'beneficiary_name' => 'Admin', 'buyer_user_id' => $m->user_id, 'buyer_name' => $m->user_name,
            'nft_purchase_id' => $b->id, 'bound_purchase_id' => $c->id, 'slot_number' => 1, 'slot_code' => '0000001', 'nft_count' => 3,
            'level' => 1, 'rate_percent' => 5, 'amount' => 150, 'status' => 'Pending', 'ist_achievement_date' => '2026-12-14', 'achievement_at' => '2026-12-14 09:15:00',
        ]);

        (require database_path('migrations/2026_12_14_000001_merge_nft_purchase_rows_into_transactions.php'))->up();

        $rows = NftPurchase::query()->where('user_id', $m->user_id)->orderBy('nft_index')->get();
        $this->assertCount(2, $rows);
        $this->assertSame([$a->id, 3, '#1–#3', '3000.00', '300.00'], [$rows[0]->id, $rows[0]->quantity, $rows[0]->nft_range, (string) $rows[0]->total_amount, (string) $rows[0]->self_bonus_amount]);
        $this->assertSame([$d->id, 1, '#4'], [$rows[1]->id, $rows[1]->quantity, $rows[1]->nft_range]);
        $income->refresh();
        $this->assertSame([$a->id, $a->id], [(int) $income->nft_purchase_id, (int) $income->bound_purchase_id]);

        // Running it again changes nothing.
        (require database_path('migrations/2026_12_14_000001_merge_nft_purchase_rows_into_transactions.php'))->up();
        $this->assertSame(2, NftPurchase::query()->where('user_id', $m->user_id)->count());
    }
}
