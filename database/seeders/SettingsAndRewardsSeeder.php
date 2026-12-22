<?php

namespace Database\Seeders;

use App\Models\NftSchedule;
use App\Models\RewardMilestone;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsAndRewardsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'nft_price' => '1000',
            'min_nft_per_buy' => '1',
            'max_nft_per_buy' => '5',
            'booking_start_ist' => '09:00:00',
            'booking_end_ist' => '08:01:59',
            'timer_synced_at' => now('Asia/Kolkata')->toDateTimeString(),
            'self_bonus_percent' => '10',
            'withdrawal_charge_percent' => '5',
            'require_directs_for_levels' => '1',
            'enable_level_income_rollover' => '1',
            'auto_release_next_slot' => '1',
            'upi_id' => 'merchant@example',
            'upi_qr_path' => 'assets/img/deposit-upi-qr.svg',
            'bep20_address' => '0x0000000000000000000000000000000000000000',
            'bep20_qr_path' => 'assets/img/deposit-bep20-qr.png',
            'usdt_inr_rate' => '85',
            'support_email' => 'support@example.com',
            'telegram_url' => 'https://t.me/example',
            'admin_referral_id' => 'DGW2026000001',
            'company_name' => 'DigiGrow',
        ];

        foreach ($defaults as $key => $val) {
            Setting::setValue($key, $val);
        }

        $milestones = [
            ['sort_order' => 1, 'label' => '1 Lakh', 'target_business' => 100000, 'reward_amount' => 800, 'required_active_directs' => 5],
            ['sort_order' => 2, 'label' => '5 Lakh', 'target_business' => 500000, 'reward_amount' => 1600, 'required_active_directs' => 5],
            ['sort_order' => 3, 'label' => '10 Lakh', 'target_business' => 1000000, 'reward_amount' => 2500, 'required_active_directs' => 5],
            ['sort_order' => 4, 'label' => '25 Lakh', 'target_business' => 2500000, 'reward_amount' => 5000, 'required_active_directs' => 5],
            ['sort_order' => 5, 'label' => '2 Crore', 'target_business' => 20000000, 'reward_amount' => 10000, 'required_active_directs' => 5],
            ['sort_order' => 6, 'label' => '5 Crore', 'target_business' => 50000000, 'reward_amount' => 50000, 'required_active_directs' => 5],
            ['sort_order' => 7, 'label' => '10 Crore', 'target_business' => 100000000, 'reward_amount' => 100000, 'required_active_directs' => 5],
        ];

        foreach ($milestones as $m) {
            RewardMilestone::query()->updateOrCreate(
                ['sort_order' => $m['sort_order']],
                $m
            );
        }

        // Seed default 90-slot schedule if not already present (matches DigiGrow_Slot_NFT_Maturity_Details.pdf)
        if (NftSchedule::query()->count() === 0) {
            $sqlPath = database_path('seeders/data/nft_schedule.sql');
            if (is_file($sqlPath)) {
                $sql = file_get_contents($sqlPath);
                if (preg_match("/INSERT INTO `nft_schedule`[^;]+;/s", $sql, $match)) {
                    preg_match_all("/\((\d+),\s*(\d+),\s*(\d+),\s*(\d+),\s*([\d.]+)\)/", $match[0], $rows, PREG_SET_ORDER);
                    foreach ($rows as $r) {
                        NftSchedule::query()->updateOrCreate(
                            ['slot_number' => (int) $r[1]],
                            [
                                'nfts_per_slot' => (int) $r[2],
                                'total_nfts' => (int) $r[3],
                                'matures_at_slot' => (int) $r[4],
                                'unit_price' => 1000.00,
                                'return_per_nft' => (float) $r[5],
                            ]
                        );
                    }
                }
            }
        }
    }
}
