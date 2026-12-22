<?php

namespace Tests\Feature;

use App\Models\NftPurchase;
use App\Models\User;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TimerSidebarAndTimezoneTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);

        $this->admin = User::query()->create([
            'user_id' => 'DGW2026000001', 'user_name' => 'Admin', 'email' => 'admin@example.com',
            'contact' => '9999999999', 'password' => Hash::make('x'), 'role' => 'admin', 'status' => 'Active',
        ]);
        $this->member = User::query()->create([
            'user_id' => 'DGW2026000002', 'user_name' => 'Member', 'email' => 'member@example.com',
            'contact' => '9999999999', 'password' => Hash::make('x'), 'role' => 'member',
            'sponsor_id' => 'DGW2026000001', 'status' => 'Active',
        ]);
    }

    public function test_application_runs_on_indian_time(): void
    {
        $this->assertSame('Asia/Kolkata', config('app.timezone'));
        $this->assertSame('Asia/Kolkata', now()->tzName);
        $this->assertSame('+05:30', config('database.connections.mysql.timezone'));
    }

    public function test_timer_card_is_on_buy_nft_pages_and_dashboards(): void
    {
        foreach ([[$this->member, 'user.buy-nft'], [$this->member, 'user.dashboard'], [$this->admin, 'admin.buy-nft'], [$this->admin, 'admin.dashboard']] as [$who, $route]) {
            $this->actingAs($who)->get(route($route))
                ->assertOk()
                ->assertSee('NFT Booking (IST)')
                ->assertSee('data-countdown-seconds', false);
        }

        // Timer Settings shortcut only on the admin dashboard card.
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('Timer Settings');
        $this->actingAs($this->member)->get(route('user.buy-nft'))->assertDontSee('Timer Settings');
    }

    public function test_member_sidebar_and_user_card_have_no_buy_nft_page_link(): void
    {
        $html = $this->actingAs($this->member)->get(route('user.dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString('href="'.route('user.buy-nft').'"', $html);
        $this->assertStringNotContainsString('dg-hero-btn-white">Buy NFT', $html);
        $this->assertStringContainsString('id="buy-nft"', $html);
        $this->assertStringContainsString('href="#buy-nft" class="dg-quick-action"', $html);
    }

    public function test_member_sidebar_follows_requested_order(): void
    {
        $this->actingAs($this->member)->get(route('user.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Dashboard', 'Deposits', 'E-Wallet (P2P)', 'My Referrals', 'Team Level', 'Buy NFT History',
                'Level Income', 'Rewards', 'Total Earning History', 'Withdrawal (5% Fee)', 'KYC Bank Details',
                'Pay', 'Receive', 'My Profile', 'Support / Help Center', 'Logout',
            ]);
    }

    public function test_member_dashboard_shows_timer_collection_and_bookings_first(): void
    {
        $this->actingAs($this->member)->get(route('user.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Welcome Back', 'E-Wallet Balance', 'NFT Booking (IST)', 'Buy NFT',
                'Booking Slot Auto Management Pay Rupees.', 'Process Start After 1 hour from Booking Time',
                'Booking Date', 'Slot No.', 'No. Of NFT', 'Status',
                'Quick Actions', 'Personal &amp; Sponsor Details',
            ], false)
            ->assertSee('No NFT bookings yet.');
    }

    public function test_timer_shows_days_hours_minutes_seconds(): void
    {
        $this->actingAs($this->member)->get(route('user.dashboard'))->assertOk()
            ->assertSeeInOrder(['data-cd-days', 'Days', 'data-cd-hours', 'Hrs', 'data-cd-mins', 'Min', 'data-cd-secs', 'Sec'], false);
        $js = file_get_contents(public_path('assets/js/digigrow-app.js'));
        $this->assertStringContainsString("querySelector('[data-cd-days]')", $js);
        $this->assertStringContainsString('secs / 86400', $js);
    }

    public function test_pages_refresh_themselves_at_9am_ist(): void
    {
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 14, 8, 59, 30, 'Asia/Kolkata'));
        foreach ([[$this->member, 'user.dashboard'], [$this->member, 'user.buy-nft'], [$this->admin, 'admin.dashboard']] as [$who, $route]) {
            $this->actingAs($who)->get(route($route))->assertOk()->assertSee('<body data-reload-in="30">', false)
                ->assertSee('Booking <strong>Open 24 hours</strong>', false)->assertSee('14 Dec, 09:00 AM')->assertDontSee('Booking Window Closed');
        }
        $js = file_get_contents(public_path('assets/js/digigrow-app.js'));
        $this->assertStringContainsString("getAttribute('data-reload-in')", $js);
        $this->assertStringContainsString('window.location.reload()', $js);
    }

    public function test_sold_out_slot_shows_next_9am_message(): void
    {
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 14, 15, 0, 0, 'Asia/Kolkata'));
        \App\Models\NftSlot::query()->create(['slot_number' => 1, 'slot_code' => '0000001', 'total_nfts' => 10, 'sold_nfts' => 10, 'status' => 'Sold Out', 'released_at' => now()->setTime(9, 0)]);
        $this->actingAs($this->member)->get(route('user.dashboard'))->assertOk()
            ->assertSee('Sold Out · Next slot 09:00 AM')
            // Same card as when NFTs are available, showing the latest slot at 0.
            ->assertSeeInOrder(['SLOT NO', '0000001', 'Total NFT', '10', 'Available NFT', '0'])->assertSee('Available 0 / 10')->assertSee('Buy NFT Now')
            ->assertSee('action="'.route('user.buy-nft.store').'"', false);
    }

    public function test_member_can_buy_nft_straight_from_dashboard(): void
    {
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 14, 10, 0, 0, 'Asia/Kolkata'));
        \App\Models\NftSlot::query()->create(['slot_number' => 1, 'slot_code' => '0000001', 'total_nfts' => 10, 'status' => 'Open']);
        $this->member->update(['ewallet_balance' => 5000]);

        $page = $this->actingAs($this->member)->get(route('user.dashboard'))->assertOk()
            ->assertSeeInOrder(['E-Wallet Balance', '₹5,000.00', 'NFT Booking (IST)', 'Buy NFT', 'Select Released Slot', 'Quantity of NFTs', 'Buy NFT Now', 'My NFT Bookings'], false);
        $page->assertDontSee('DigiGrow NFT Collection')->assertDontSee('Go to Buy NFT');
        $page->assertSee('action="'.route('user.buy-nft.store').'"', false);

        $this->from(route('user.dashboard'))->actingAs($this->member)
            ->post(route('user.buy-nft.store'), ['slot_number' => 1, 'quantity' => 2])
            ->assertRedirect(route('user.dashboard'))->assertSessionHas('success');

        // 2 NFTs bought together are one transaction (one row, quantity 2).
        $tx = NftPurchase::query()->where('user_id', $this->member->user_id)->sole();
        $this->assertSame([2, 1, '#1–#2', '2000.00', '200.00'], [$tx->quantity, $tx->nft_index, $tx->nft_range, (string) $tx->total_amount, (string) $tx->self_bonus_amount]);

        // The page shown after buying opens the "purchased" popup once, with the details.
        $this->from(route('user.dashboard'))->actingAs($this->member->fresh())
            ->post(route('user.buy-nft.store'), ['slot_number' => 1, 'quantity' => 1])->assertSessionHas('nft_purchase');
        $this->actingAs($this->member->fresh())->get(route('user.dashboard'))->assertOk()
            ->assertSee('NFT Purchased Successfully!')
            ->assertSeeInOrder(['Slot No.', '0000001', 'NFTs', '1', '#3', 'Amount Paid', '₹1,000.00', 'Matures at Slot', '0000004', 'Return on Maturity', '₹1,100.00', 'E-Wallet Balance', '₹2,000.00'], false)
            ->assertSee(route('user.nft-history'), false);
        $this->actingAs($this->member->fresh())->get(route('user.dashboard'))->assertOk()->assertDontSee('NFT Purchased Successfully!');
        $this->assertSame('2000.00', (string) $this->member->fresh()->ewallet_balance);
    }

    public function test_nfts_bought_together_show_as_one_booking_row(): void
    {
        $make = fn (int $idx, string $at, string $status = 'Active') => NftPurchase::query()->create([
            'user_id' => $this->member->user_id, 'user_name' => 'Member', 'slot_number' => 1, 'slot_code' => '0000001',
            'nft_index' => $idx, 'quantity' => 1, 'maturity_slot_number' => 4, 'status' => $status,
            'ist_purchase_date' => substr($at, 0, 10), 'purchased_at' => $at,
        ]);
        // An older single booking + the latest booking of 3 NFTs (one already matured).
        $make(1, '2026-12-14 08:30:00', 'Matured');
        $make(4, '2026-12-14 09:15:00');
        $make(5, '2026-12-14 09:15:00', 'Matured');
        $make(6, '2026-12-14 09:15:00');

        // The dashboard shows only the latest booking (as one row); the rest live on the full history page.
        $res = $this->actingAs($this->member)->get(route('user.dashboard'))->assertOk();
        $res->assertSeeInOrder(['My NFT Bookings', 'View Full History', '14 Dec 2026, 09:15 AM', '3 NFTs', '#4–#6', 'Partly Matured'], false);
        $res->assertDontSee('14 Dec 2026, 08:30 AM');
        preg_match('~My NFT Bookings.*?<tbody>(.*?)</tbody>~s', $res->getContent(), $m);
        $this->assertSame(1, substr_count($m[1] ?? '', '<tr'));
        $this->actingAs($this->member)->get(route('user.nft-history'))->assertOk()->assertSee('#1')->assertSee('#4')->assertSee('#6');
    }

    public function test_buy_card_refresh_button_reads_live_availability(): void
    {
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 14, 10, 0, 0, 'Asia/Kolkata'));
        \App\Models\NftSlot::query()->create(['slot_number' => 3, 'slot_code' => '0000003', 'total_nfts' => 10, 'sold_nfts' => 3, 'status' => 'Open', 'released_at' => now()]);

        foreach (['user.dashboard', 'user.buy-nft'] as $route) {
            $this->actingAs($this->member)->get(route($route))->assertOk()
                ->assertSee('data-nft-refresh="'.route('user.nft-availability').'"', false)
                ->assertSee('data-slot-card data-nft-open-slots="3"', false)
                ->assertSee('<dd data-nft-avail="3">7</dd>', false);
        }

        \App\Models\NftSlot::query()->where('slot_number', 3)->update(['sold_nfts' => 8]);
        $this->actingAs($this->member)->getJson(route('user.nft-availability'))->assertOk()
            ->assertJson(['slots' => [['slot' => 3, 'code' => '0000003', 'available' => 2, 'total' => 10]]])
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringContainsString("data-nft-refresh", file_get_contents(public_path('assets/js/digigrow-app.js')));

        auth()->logout();
        $this->getJson(route('user.nft-availability'))->assertUnauthorized();
    }
}
