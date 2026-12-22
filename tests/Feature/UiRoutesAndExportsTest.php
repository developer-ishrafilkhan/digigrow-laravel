<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UiRoutesAndExportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);

        $this->admin = User::query()->create([
            'user_id' => 'DGW2026000001',
            'user_name' => 'Admin',
            'email' => 'admin@example.com',
            'contact' => '9000000000',
            'password' => Hash::make('Test-Admin-1'),
            'role' => 'admin',
            'status' => 'Active',
        ]);

        $this->member = User::query()->create([
            'user_id' => 'DGW2026000002',
            'user_name' => 'Demo Member',
            'email' => 'member@example.com',
            'contact' => '9000000001',
            'password' => Hash::make('Test-Member-1'),
            'role' => 'member',
            'sponsor_id' => 'DGW2026000001',
            'sponsor_name' => 'Admin',
            'status' => 'Active',
        ]);
    }

    public function test_all_user_panel_pages_render_200(): void
    {
        $routes = [
            'user.dashboard',
            'user.profile',
            'user.deposits',
            'user.ewallet',
            'user.earning-history',
            'user.referrals',
            'user.team-level',
            'user.buy-nft',
            'user.nft-history',
            'user.level-income',
            'user.rewards',
            'user.kyc',
            'user.withdrawal',
            'user.receive',
            'user.pay',
            'user.support',
        ];

        $this->actingAs($this->member);
        foreach ($routes as $name) {
            $this->get(route($name))->assertStatus(200);
        }

        $this->get(route('user.buy-nft'))
            ->assertStatus(200)
            ->assertSee('Your E-Wallet')
            ->assertDontSee('Total NFT Available')
            ->assertDontSee('Remaining Today')
            ->assertDontSee("Today's Purchased", false);
    }

    public function test_all_admin_panel_pages_and_exports_render_200(): void
    {
        $routes = [
            'admin.dashboard',
            'admin.ewallet',
            'admin.earning-history',
            'admin.kyc',
            'admin.withdrawals',
            'admin.deposits',
            'admin.referrals',
            'admin.team-level',
            'admin.users',
            'admin.buy-nft',
            'admin.nft-history',
            'admin.release-nft',
            'admin.manage-nft',
            'admin.level-income',
            'admin.rewards',
            'admin.receive',
            'admin.pay',
            'admin.support',
        ];

        $this->actingAs($this->admin);
        foreach ($routes as $name) {
            $this->get(route($name))->assertStatus(200);
        }

        // Exports & lookup API
        $this->get(route('admin.users.export.pdf'))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin.users.export.excel'))
            ->assertStatus(200);

        $this->getJson(route('api.member.lookup', ['userId' => $this->member->user_id]))
            ->assertStatus(200)
            ->assertJson(['found' => true, 'user_name' => 'Demo Member']);

        $this->get(route('admin.manage-nft'))
            ->assertStatus(200)
            ->assertDontSee('USDT to INR Conversion Rate')
            ->assertDontSee('USDT BEP-20 Receiving Address');

        $this->post(route('admin.manage-nft.update'), [
            'min_nft_per_buy' => 1,
            'max_nft_per_buy' => 5,
            'nft_price' => 1000,
            'upi_id' => 'merchant@example',
        ])->assertRedirect();
    }

    public function test_sidebar_has_member_avatar_uncategorized_menu_and_profile_upload(): void
    {
        $this->actingAs($this->member);

        $response = $this->get(route('user.dashboard'))
            ->assertStatus(200)
            ->assertSee('dg-member-avatar', false)
            ->assertSee('dg-timer-card', false)
            ->assertSee('data-countdown-seconds', false)
            ->assertDontSee('dg-bottom-nav', false)
            ->assertDontSee('dg-theme-select', false)
            ->assertDontSee('dg-nav-caption', false)
            ->assertDontSee('dg-nav-group-items', false);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $this->member->profile_image_url);
        $response->assertSee($this->member->profile_image_url, false);

        $this->actingAs($this->admin);
        $this->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('dg-timer-card', false)
            ->assertSee('data-countdown-seconds', false)
            ->assertDontSee('dg-bottom-nav', false)
            ->assertDontSee('dg-theme-select', false);

        $this->actingAs($this->member);

        $file = UploadedFile::fake()->image('member-photo.png', 120, 120);
        $this->post(route('user.profile.update'), [
            'user_name' => 'Demo Updated',
            'contact' => '9000000001',
            'profile_image' => $file,
        ])->assertRedirect();

        $this->member->refresh();
        $this->assertNotNull($this->member->profile_image);
        $uploadedPath = public_path($this->member->profile_image);
        $this->assertFileExists($uploadedPath);

        $this->get(route('user.dashboard'))
            ->assertStatus(200)
            ->assertSee($this->member->profile_image, false);

        $this->post(route('user.profile.update'), [
            'user_name' => 'Demo Member',
            'contact' => '9000000001',
            'remove_profile_image' => '1',
        ])->assertRedirect();

        $this->member->refresh();
        $this->assertNull($this->member->profile_image);
        $this->assertFileDoesNotExist($uploadedPath);
    }
}
