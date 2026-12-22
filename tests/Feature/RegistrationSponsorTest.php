<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationSponsorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);
        foreach ([['DGW2026000001', 'Admin', 'admin', 'Active'], ['DGW1111111111', 'Ravi', 'member', 'Pending'], ['DGW2222222222', 'Blocked', 'member', 'Suspended']] as [$id, $name, $role, $status]) {
            User::query()->create(['user_id' => $id, 'user_name' => $name, 'email' => strtolower($name).'@example.com', 'password' => Hash::make('x'), 'role' => $role, 'status' => $status]);
        }
    }

    private function submit(array $over = [])
    {
        return $this->from('/register')->post('/register', $over + [
            'user_name' => 'New Member', 'email' => 'new@example.com', 'contact' => '9000000000',
            'password' => 'Pass@123', 'password_confirmation' => 'Pass@123',
        ]);
    }

    public function test_sponsor_is_prefilled_only_by_a_valid_referral_link(): void
    {
        $this->get('/register')->assertOk()->assertDontSee('DGW2026000001');
        $this->get('/register?ref=dgw1111111111')->assertOk()->assertSee('value="DGW1111111111"', false)->assertSee('Ravi');
        foreach (['DGW9999999999', 'DGW2222222222', ''] as $bad) {
            $this->get('/register?ref='.$bad)->assertOk()->assertSee('name="sponsor_id" type="text" class="dg-input" data-member-lookup="sponsor-name-preview" value=""', false);
        }
        $this->get('/register?ref[]=x')->assertOk();
    }

    public function test_registration_needs_a_genuine_sponsor(): void
    {
        foreach ([[], ['sponsor_id' => ''], ['sponsor_id' => '   '], ['sponsor_id' => 'DGW9999999999'], ['sponsor_id' => 'DGW2222222222']] as $bad) {
            $this->submit($bad)->assertRedirect('/register')->assertSessionHasErrors('sponsor_id');
            $this->assertGuest();
        }
        $this->assertSame(3, User::query()->count());

        $this->submit(['sponsor_id' => ' dgw1111111111 '])->assertRedirect(route('register.success'));
        $this->assertSame('DGW1111111111', User::query()->where('email', 'new@example.com')->value('sponsor_id'));
    }
}
