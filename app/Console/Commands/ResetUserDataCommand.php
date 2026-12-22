<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wipes all member data for a fresh start: every non-admin user, and every
 * transaction, deposit, withdrawal, purchase, income, payout, reward, KYC record
 * and support ticket. Admin accounts (role = admin) are kept with their login
 * details; their wallet totals are set back to 0.
 *
 * Kept: admin users, settings, nft_schedules, reward_milestones.
 * This cannot be undone. Take a database backup first.
 */
class ResetUserDataCommand extends Command
{
    protected $signature = 'digigrow:reset-user-data
                            {--keep-slots : Keep the opened NFT slots (sold counts are set back to 0) instead of deleting them}
                            {--force : Skip the confirmation prompt}';

    protected $description = 'Delete all member users and all their data; keep admin accounts only';

    /** Tables emptied completely. */
    private const WIPE_TABLES = [
        'user_upline_levels',
        'ewallet_transactions',
        'deposits',
        'kyc_details',
        'withdrawals',
        'nft_purchases',
        'level_incomes',
        'maturity_allocations',
        'maturity_payouts',
        'reward_claims',
        'support_tickets',
        'password_reset_tokens',
    ];

    /** Slot history, emptied unless --keep-slots. */
    private const SLOT_TABLES = ['nft_slots', 'nft_releases'];

    public function handle(): int
    {
        $admins = DB::table('users')->where('role', 'admin')->get(['id', 'user_id', 'email']);

        if ($admins->isEmpty()) {
            $this->error('No admin user found. Stopping so you are not locked out.');
            return self::FAILURE;
        }

        $keepSlots = (bool) $this->option('keep-slots');
        $tables = array_values(array_filter(
            array_merge(self::WIPE_TABLES, $keepSlots ? [] : self::SLOT_TABLES),
            fn ($t) => Schema::hasTable($t)
        ));

        $this->warn('Database: ' . DB::connection()->getDatabaseName() . ' on ' . config('database.connections.' . config('database.default') . '.host'));
        $this->line('Admin accounts kept: ' . $admins->map(fn ($a) => "{$a->user_id} <{$a->email}>")->implode(', '));
        $this->newLine();

        $rows = [['users (members)', DB::table('users')->where('role', '!=', 'admin')->count()]];
        foreach ($tables as $t) {
            $rows[] = [$t, DB::table($t)->count()];
        }
        $this->table(['Will delete from', 'Rows'], $rows);
        if ($keepSlots) {
            $this->line('NFT slots are kept; sold counts go back to 0 and every slot reopens.');
        }

        if (! $this->option('force')
            && $this->ask('This cannot be undone. Type DELETE to continue') !== 'DELETE') {
            $this->info('Cancelled. Nothing was changed.');
            return self::SUCCESS;
        }

        // Avatar files of members, removed after the rows are gone.
        $avatarFiles = DB::table('users')
            ->where('role', '!=', 'admin')
            ->whereNotNull('profile_image')
            ->pluck('profile_image');

        $adminIds = $admins->pluck('id')->all();

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($tables as $t) {
                DB::table($t)->truncate();
            }

            DB::table('users')->where('role', '!=', 'admin')->delete();

            DB::table('users')->where('role', 'admin')->update([
                'ewallet_balance' => 0,
                'level_income_total' => 0,
                'rewards_total' => 0,
                'updated_at' => now(),
            ]);

            if ($keepSlots && Schema::hasTable('nft_slots')) {
                DB::table('nft_slots')->update(['sold_nfts' => 0, 'status' => 'Open', 'sold_out_at' => null]);
            }

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')
                    ->where(fn ($q) => $q->whereNull('user_id')->orWhereNotIn('user_id', $adminIds))
                    ->delete();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $avatarDir = realpath(public_path('uploads/avatars'));
        $removedFiles = 0;
        foreach ($avatarFiles as $path) {
            $full = realpath(public_path(ltrim((string) $path, '/')));
            if ($full && $avatarDir && str_starts_with($full, $avatarDir . DIRECTORY_SEPARATOR) && is_file($full)) {
                @unlink($full) && $removedFiles++;
            }
        }

        Artisan::call('cache:clear');

        $this->info("Done. Kept {$admins->count()} admin account(s); removed all member data and {$removedFiles} avatar file(s).");

        return self::SUCCESS;
    }
}
