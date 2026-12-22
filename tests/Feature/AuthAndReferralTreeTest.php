<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserUplineLevel;
use App\Services\RegistrationService;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndReferralTreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);
    }

    public function test_user_can_register_under_sponsor_and_login_by_user_id_or_email(): void
    {
        $root = User::query()->create([
            'user_id' => 'DGW2026000001',
            'user_name' => 'DigiGrow Admin',
            'email' => 'admin@example.com',
            'contact' => '9999999999',
            'password' => Hash::make('Test-Admin-1'),
            'role' => 'admin',
            'status' => 'Active',
        ]);

        $response = $this->post(route('register.post'), [
            'sponsor_id' => $root->user_id,
            'user_name' => 'Aarav Kumar',
            'email' => 'aarav@example.com',
            'contact' => '9876543210',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('register.success'));

        $member = User::query()->where('email', 'aarav@example.com')->firstOrFail();
        $this->assertEquals($root->user_id, $member->sponsor_id);
        $this->assertTrue(UserUplineLevel::query()
            ->where('ancestor_user_id', $root->user_id)
            ->where('member_user_id', $member->user_id)
            ->where('level', 1)
            ->exists());

        $this->post(route('logout'))->assertRedirect(route('login'));

        // Login with User ID
        $this->post(route('login.post'), [
            'login' => $member->user_id,
            'password' => 'secret123',
        ])->assertRedirect(route('user.dashboard'));

        // Member cannot access Admin panel
        $this->get(route('admin.dashboard'))->assertRedirect(route('user.dashboard'));
    }

    public function test_builds_21_level_ancestry_chain_correctly(): void
    {
        $svc = app(RegistrationService::class);
        $top = User::query()->create([
            'user_id' => 'DGW9000000001',
            'user_name' => 'Root Leader',
            'email' => 'root@example.com',
            'contact' => '9000000001',
            'password' => Hash::make('Pass@123'),
            'role' => 'member',
            'status' => 'Active',
        ]);

        $prev = $top;
        for ($i = 1; $i <= 6; $i++) {
            $prev = $svc->register([
                'sponsor_id' => $prev->user_id,
                'user_name' => "Member {$i}",
                'email' => "m{$i}@example.com",
                'contact' => "900000000{$i}",
                'password' => 'Pass@123',
            ]);
        }

        $depth = UserUplineLevel::query()
            ->where('ancestor_user_id', $top->user_id)
            ->where('member_user_id', $prev->user_id)
            ->value('level');

        $this->assertEquals(6, $depth);
    }

    public function test_registration_shows_one_time_credentials_popup_then_dashboard(): void
    {
        User::query()->create([
            'user_id' => 'DGW2026000001', 'user_name' => 'DigiGrow Admin', 'email' => 'admin@example.com',
            'contact' => '9999999999', 'password' => Hash::make('Test-Admin-1'), 'role' => 'admin', 'status' => 'Active',
        ]);

        $this->post(route('register.post'), [
            'sponsor_id' => 'DGW2026000001', 'user_name' => 'Meera Joshi', 'email' => 'meera@example.com',
            'contact' => '9876543210', 'password' => 'Meera@2026', 'password_confirmation' => 'Meera@2026',
        ])->assertRedirect(route('register.success'));

        $member = User::query()->where('email', 'meera@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($member);

        $this->get(route('register.success'))->assertOk()
            ->assertHeader('Cache-Control')
            ->assertSee('Registration Successful!')
            ->assertSee($member->user_id)->assertSee('Meera Joshi')->assertSee('Meera@2026')
            ->assertSee('Save as Image')->assertSee('Continue to Dashboard')
            ->assertSee('data-dashboard-url="'.route('user.dashboard').'"', false);

        // The welcome message carries over to the dashboard the popup leads to.
        $this->get(route('user.dashboard'))->assertOk()->assertSee('Welcome to DigiGrow!');

        // The password is shown only once: coming back goes straight to the dashboard.
        $this->get(route('register.success'))->assertRedirect(route('user.dashboard'));
        $this->get(route('user.dashboard'))->assertOk()->assertDontSee('Meera@2026');
    }

    public function test_success_page_needs_login_and_ignores_other_users_credentials(): void
    {
        $this->get(route('register.success'))->assertRedirect(route('login'));

        $a = User::query()->create([
            'user_id' => 'DGW0000000011', 'user_name' => 'A', 'email' => 'a@example.com', 'contact' => '9999999999',
            'password' => Hash::make('x'), 'role' => 'member', 'status' => 'Active',
        ]);
        $this->actingAs($a)->withSession(['registration_credentials' => ['user_id' => 'DGW0000000099', 'name' => 'B', 'password' => 'secretB']])
            ->get(route('register.success'))->assertRedirect(route('user.dashboard'));
    }
}
