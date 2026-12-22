<?php

namespace Tests\Feature;

use App\Models\NftPurchase;
use App\Models\NftSlot;
use App\Models\User;
use App\Services\NftPurchaseService;
use App\Services\RegistrationService;
use App\Services\SlotMaturityService;
use Carbon\Carbon;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use PDOException;
use Tests\TestCase;

/** No RefreshDatabase here: a retry only happens for the outermost transaction, as in a real request. */
class NftPurchaseDeadlockRetryTest extends TestCase
{
    use DatabaseMigrations;

    public function test_a_purchase_hit_by_a_deadlock_is_retried_and_charged_once(): void
    {
        $this->seed(SettingsAndRewardsSeeder::class);
        User::query()->create([
            'user_id' => 'DGW2026000001', 'user_name' => 'Admin', 'email' => 'admin@example.com',
            'password' => Hash::make('x'), 'role' => 'admin', 'status' => 'Active',
        ]);
        $at = Carbon::create(2026, 12, 14, 10, 0, 0, 'Asia/Kolkata');
        $this->travelTo($at);
        app(SlotMaturityService::class)->releaseSlots(1, 'manual', 'DGW2026000001');
        $m = app(RegistrationService::class)->register([
            'sponsor_id' => 'DGW2026000001', 'user_name' => 'Buyer', 'email' => 'b@example.com', 'contact' => '9999999999', 'password' => 'Pass@123',
        ]);
        $m->update(['ewallet_balance' => 5000]);

        // The first attempt dies the way MySQL kills a deadlock victim; the second goes through.
        $failed = false;
        NftSlot::saving(function () use (&$failed) {
            if (! $failed) {
                $failed = true;
                throw new QueryException('mysql', 'update nft_slots', [], new PDOException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction'));
            }
        });

        app(NftPurchaseService::class)->buy($m->user_id, 1, 1, $at);

        $this->assertTrue($failed);
        $this->assertSame(1, NftPurchase::query()->where('user_id', $m->user_id)->count());
        $this->assertSame(1, (int) NftSlot::query()->where('slot_number', 1)->value('sold_nfts'));
        $this->assertEqualsWithDelta(4000, (float) $m->fresh()->ewallet_balance, 0.001);
    }
}
