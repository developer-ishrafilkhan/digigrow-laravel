<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\KycDetail;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\DepositWithdrawalService;
use App\Services\WalletService;
use Database\Seeders\SettingsAndRewardsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WalletDepositWithdrawalKycTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $alice;
    private User $bob;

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
            'status' => 'Active',
        ]);
        $this->alice = User::query()->create([
            'user_id' => 'DGW1000000001',
            'user_name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => Hash::make('Pass@123'),
            'role' => 'member',
            'ewallet_balance' => 5000.00,
            'status' => 'Active',
        ]);
        $this->bob = User::query()->create([
            'user_id' => 'DGW1000000002',
            'user_name' => 'Bob',
            'email' => 'bob@example.com',
            'password' => Hash::make('Pass@123'),
            'role' => 'member',
            'ewallet_balance' => 100.00,
            'status' => 'Active',
        ]);
    }

    public function test_atomic_p2p_transfer_and_overdraft_protection(): void
    {
        $wallet = app(WalletService::class);
        $wallet->transferP2P($this->alice->user_id, $this->bob->user_id, 1500.00, 'Helping out');

        $this->assertEquals(3500.00, (float) $this->alice->fresh()->ewallet_balance);
        $this->assertEquals(1600.00, (float) $this->bob->fresh()->ewallet_balance);

        $this->expectException(DomainException::class);
        $wallet->transferP2P($this->bob->user_id, $this->alice->user_id, 9999.00);
    }

    public function test_deposit_approval_credits_ewallet_for_upi_and_bep20(): void
    {
        $svc = app(DepositWithdrawalService::class);

        $upi = $svc->submitDeposit($this->bob->user_id, 'UPI', 'UTR1234567890', 2000.00);
        $usdt = $svc->submitDeposit($this->bob->user_id, 'USDT_BEP20', '0xHASH123', 10.00); // 10 * 85 = 850 INR

        $svc->reviewDeposit($upi->id, 'approve', $this->admin->user_id, 'UTR confirmed');
        $svc->reviewDeposit($usdt->id, 'approve', $this->admin->user_id, 'Tx confirmed');

        $this->assertEquals(100.00 + 2000.00 + 850.00, (float) $this->bob->fresh()->ewallet_balance);
        $this->assertEquals('Success', Deposit::find($upi->id)->status);
    }

    public function test_kyc_gate_5_percent_charge_and_rejection_refund(): void
    {
        $svc = app(DepositWithdrawalService::class);

        // Withdrawal blocked before KYC verification
        try {
            $svc->requestWithdrawal($this->alice->user_id, 1000.00);
            $this->fail('Expected DomainException without verified KYC');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Verified KYC', $e->getMessage());
        }

        // Submit & verify KYC
        $kyc = $svc->submitKyc($this->alice->user_id, [
            'bank_name' => 'State Bank of India',
            'account_holder_name' => 'Alice Kumari',
            'account_number' => '12345678901',
            'ifsc_code' => 'sbin0001234',
            'upi_id' => 'alice@ybl',
        ]);
        $svc->reviewKyc($kyc->id, 'approve', $this->admin->user_id);
        $this->assertEquals('Success', KycDetail::find($kyc->id)->status);

        // Request withdrawal ₹1,000 -> 5% charge ₹50, Net ₹950
        $w = $svc->requestWithdrawal($this->alice->user_id, 1000.00);
        $this->assertEquals(50.00, (float) $w->service_charge);
        $this->assertEquals(950.00, (float) $w->net_amount);
        $this->assertEquals(4000.00, (float) $this->alice->fresh()->ewallet_balance);

        // Reject refunds ₹1,000
        $svc->reviewWithdrawal($w->id, 'reject', $this->admin->user_id, 'Invalid IFSC');
        $this->assertEquals('Rejected', Withdrawal::find($w->id)->status);
        $this->assertEquals(5000.00, (float) $this->alice->fresh()->ewallet_balance);
    }

    public function test_minimum_withdrawal_is_1000(): void
    {
        $svc = app(DepositWithdrawalService::class);
        $kyc = $svc->submitKyc($this->alice->user_id, [
            'bank_name' => 'State Bank of India', 'account_holder_name' => 'Alice Kumari', 'account_number' => '12345678901',
            'ifsc_code' => 'SBIN0001234', 'upi_id' => 'alice@sbi',
        ]);
        $svc->reviewKyc($kyc->id, 'approve', 'DGW2026000001');

        $this->actingAs($this->alice)->get(route('user.withdrawal'))->assertOk()
            ->assertSee('min="1000"', false)->assertSee('Min ₹1,000');

        $this->actingAs($this->alice)->post(route('user.withdrawal.store'), ['amount' => 999])
            ->assertSessionHasErrors(['amount' => 'Minimum withdrawal is ₹1,000.']);
        try {
            $svc->requestWithdrawal($this->alice->user_id, 500.00);
            $this->fail('Expected the service to refuse ₹500');
        } catch (DomainException $e) {
            $this->assertSame('Minimum withdrawal is ₹1,000.', $e->getMessage());
        }
        $this->assertSame(0, \App\Models\Withdrawal::query()->count());
        $this->assertEquals(5000.00, (float) $this->alice->fresh()->ewallet_balance);

        $this->actingAs($this->alice)->post(route('user.withdrawal.store'), ['amount' => 1000])->assertSessionHas('success');
        $this->assertEquals(4000.00, (float) $this->alice->fresh()->ewallet_balance);
    }
}
