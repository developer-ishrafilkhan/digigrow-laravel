<?php

namespace Tests\Feature;

use App\Models\NftPurchase;
use App\Models\Setting;
use App\Models\User;
use App\Services\SlotMaturityService;
use App\Support\BuyQueue;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class BuyQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        @mkdir(storage_path('framework/testing'), 0755, true);
        @unlink(storage_path('framework/testing/buy-queue.json'));
        $this->travelTo(now('Asia/Kolkata')->setTime(10, 0));
    }

    public function test_fifteen_members_get_in_per_second_in_order(): void
    {
        $waits = [];
        for ($i = 1; $i <= 50; $i++) {
            $waits[] = BuyQueue::take("DGW{$i}")['wait_ms'];
        }
        $this->assertSame([15, 15, 15, 5], array_values(array_count_values($waits)));
        $this->assertSame([0, 1000, 2000, 3000], array_keys(array_count_values($waits)));
    }

    public function test_pressing_again_keeps_the_place_in_the_line(): void
    {
        for ($i = 1; $i <= 40; $i++) {
            BuyQueue::take("DGW{$i}");
        }
        $this->assertSame(2000, BuyQueue::take('DGW40')['wait_ms']);
        $this->assertSame(2000, BuyQueue::take('DGW40')['wait_ms']);
        $this->assertSame(2000, BuyQueue::take('DGW41')['wait_ms']);
    }

    public function test_queue_address_is_personal_and_uses_no_database(): void
    {
        $url = URL::signedRoute('nft.queue', ['m' => 'DGW1'], absolute: false);
        DB::enableQueryLog();
        $this->get($url)->assertOk()->assertJson(['wait_ms' => 0])->assertHeaderMissing('Set-Cookie');
        $this->assertSame([], DB::getQueryLog());
        $this->get(str_replace('DGW1', 'DGW2', $url))->assertForbidden();
    }

    public function test_buy_answers_in_place_and_keeps_the_receipt_for_the_reload(): void
    {
        $this->seed(SettingsAndRewardsSeeder::class);
        Setting::setValue('auto_release_next_slot', '0');
        $member = User::query()->create([
            'user_id' => 'DGW2026000002', 'user_name' => 'Member', 'email' => 'm@example.com', 'contact' => '9999999999',
            'password' => 'x', 'role' => 'member', 'status' => 'Active', 'ewallet_balance' => 1000,
        ]);
        app(SlotMaturityService::class)->releaseSlots(1, 'manual', 'DGW2026000002');
        $buy = ['slot_number' => 1, 'quantity' => 1];

        $this->actingAs($member)->postJson(route('user.buy-nft.store'), $buy)->assertOk()->assertJson(['ok' => true])
            ->assertSessionHas('success')->assertSessionHas('nft_purchase');
        // Wallet is empty now: refused with the reason, nothing bought.
        $this->postJson(route('user.buy-nft.store'), $buy)->assertOk()->assertJson(['ok' => false])->assertJsonStructure(['message']);
        $this->assertSame(1, NftPurchase::query()->count());
        // Without JavaScript the form still works as before.
        $this->post(route('user.buy-nft.store'), $buy)->assertRedirect()->assertSessionHas('error');
        $this->get(route('user.dashboard'))->assertOk()->assertSee('data-queue-url="/nft/queue?m=DGW2026000002', false);
    }
}
