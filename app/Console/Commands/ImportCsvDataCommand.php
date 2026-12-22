<?php

namespace App\Console\Commands;

use App\Models\Deposit;
use App\Models\KycDetail;
use App\Models\NftRelease;
use App\Models\NftSchedule;
use App\Models\NftSlot;
use App\Models\User;
use App\Models\UserUplineLevel;
use App\Models\Withdrawal;
use App\Services\NftPurchaseService;
use App\Services\WalletService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Rebuilds all member data from the DigiGrow CSV exports (csvdata/):
 *   users_master, nft_release_log, level_income_history (one row per NFT bought),
 *   deposits, withdrawals, kyc_bank_details.
 *
 * Events are replayed in time order through the app's own services, so NFT purchases,
 * level income (all 21 levels), slot sell-outs, maturity payouts and the wallet ledger are
 * created exactly as the app would have created them. Wallet balances, level income and
 * reward totals are then set to the values in users_master (the CSV is the source of truth);
 * any difference is posted to the ledger as a visible reconciliation entry.
 *
 * Run only on an empty database (after digigrow:reset-user-data). Everything runs in one
 * transaction: on any error nothing is saved.
 */
class ImportCsvDataCommand extends Command
{
    protected $signature = 'digigrow:import-csv
                            {dir : Folder holding the DigiGrow_*.csv files}
                            {--password= : Login password given to imported members (required)}
                            {--force : Skip the confirmation prompt}';

    protected $description = 'Import members, NFT purchases, level income, deposits, withdrawals and KYC from the CSV exports';

    private const TZ = 'Asia/Kolkata';
    private const ROOT_ADMIN = 'DGW2026000001';

    private array $stats = [];

    public function handle(NftPurchaseService $purchases, WalletService $wallet): int
    {
        $dir = rtrim((string) $this->argument('dir'), '/');

        if (trim((string) $this->option('password')) === '') {
            $this->error('Set a login password for the imported members with --password=...');
            return self::FAILURE;
        }

        $users = $this->readCsv("$dir/DigiGrow_users_master.csv");
        $releases = $this->readCsv("$dir/DigiGrow_nft_release_log.csv");
        $incomeRows = $this->readCsv("$dir/DigiGrow_level_income_history.csv");
        $deposits = $this->readCsv("$dir/DigiGrow_deposits.csv");
        $withdrawals = $this->readCsv("$dir/DigiGrow_withdrawals.csv");
        $kycs = $this->readCsv("$dir/DigiGrow_kyc_bank_details.csv");

        $byId = [];
        foreach ($users as $u) {
            $byId[$u['User ID']] = $u;
        }
        $this->validate($users, $byId, $incomeRows, $deposits, $withdrawals, $kycs);

        $admin = User::query()->where('user_id', self::ROOT_ADMIN)->where('role', 'admin')->first();
        if (! $admin) {
            $this->error('Admin '.self::ROOT_ADMIN.' not found.');
            return self::FAILURE;
        }
        $existing = User::query()->where('role', '!=', 'admin')->count()
            + DB::table('nft_purchases')->count() + DB::table('nft_slots')->count()
            + DB::table('deposits')->count() + DB::table('ewallet_transactions')->count();
        if ($existing > 0) {
            $this->error('Member data already exists. Run digigrow:reset-user-data first.');
            return self::FAILURE;
        }

        $this->warn('Database: '.DB::connection()->getDatabaseName());
        $this->table(['CSV', 'Rows'], [
            ['Members (+ admin)', count($users)],
            ['NFT releases', count($releases)],
            ['NFT purchases (level income history)', count($incomeRows)],
            ['Deposits', count($deposits)],
            ['Withdrawals', count($withdrawals)],
            ['KYC', count($kycs)],
        ]);

        if (! $this->option('force') && ! $this->confirm('Import this data now?')) {
            $this->info('Cancelled. Nothing was changed.');
            return self::SUCCESS;
        }

        $memberHash = Hash::make((string) $this->option('password'));

        DB::transaction(function () use ($users, $byId, $releases, $incomeRows, $deposits, $withdrawals, $kycs, $memberHash, $purchases, $wallet) {
            $this->importUsers($users, $memberHash);
            $this->buildUplines();
            $this->importReleases($releases);
            $this->importKyc($kycs);

            // Time-ordered replay of money events.
            $events = [];
            foreach ($deposits as $i => $d) {
                $events[] = ['at' => $this->dt($d['Date']), 'seq' => 0, 'ord' => $i, 'type' => 'deposit', 'row' => $d];
            }
            foreach ($incomeRows as $r) {
                // SR. NO. 1 is the newest row: higher numbers happened first.
                $events[] = ['at' => $this->dt($r['Achievement Date']), 'seq' => 1, 'ord' => -(int) $r['SR. NO.'], 'type' => 'purchase', 'row' => $r];
            }
            foreach ($withdrawals as $w) {
                $events[] = ['at' => $this->dt($w['Date']), 'seq' => 2, 'ord' => (int) $w['S. No.'], 'type' => 'withdrawal', 'row' => $w];
            }
            usort($events, fn ($a, $b) => [$a['at']->timestamp, $a['seq'], $a['ord']] <=> [$b['at']->timestamp, $b['seq'], $b['ord']]);

            foreach ($events as $e) {
                match ($e['type']) {
                    'deposit' => $this->replayDeposit($e['row'], $e['at'], $wallet),
                    'purchase' => $this->replayPurchase($e['row'], $e['at'], $purchases, $wallet),
                    'withdrawal' => $this->replayWithdrawal($e['row'], $e['at'], $wallet),
                };
            }

            $this->finalise($byId, $wallet);
        });

        $this->report($byId);

        return self::SUCCESS;
    }

    private function importUsers(array $users, string $memberHash): void
    {
        foreach ($users as $u) {
            $id = $u['User ID'];
            $data = [
                'legacy_sno' => (int) $u['S. No.'],
                'user_name' => trim($u['User Name']),
                'sponsor_id' => $this->nullable($u['Sponsor ID']),
                'sponsor_name' => $this->nullable($u['Sponsor Name'], ['Not assigned']),
                'registration_date' => $this->date($u['Registration Date']),
                'ewallet_balance' => 0,
                'level_income_total' => 0,
                'rewards_total' => 0,
            ];

            if ($id === self::ROOT_ADMIN) {
                // Keep the admin's login (email, password, avatar) as it is.
                User::query()->where('user_id', $id)->update($data + ['updated_at' => now()]);
                continue;
            }

            User::query()->create($data + [
                'user_id' => $id,
                'email' => strtolower(trim($u['E-mail'])),
                'contact' => $this->nullable($u['Contact No.'], ['Not provided']),
                'password' => $memberHash,
                'role' => 'member',
                'status' => 'Pending',
                'activation_date' => null,
            ]);
        }
    }

    private function buildUplines(): void
    {
        $all = User::query()->get()->keyBy('user_id');
        $rows = [];
        foreach ($all as $member) {
            $sponsorId = $member->sponsor_id;
            $level = 1;
            $seen = [$member->user_id => true];
            while ($sponsorId && $level <= 21 && ! isset($seen[$sponsorId]) && ($ancestor = $all->get($sponsorId))) {
                $seen[$sponsorId] = true;
                $rows[] = [
                    'ancestor_user_id' => $ancestor->user_id,
                    'member_user_id' => $member->user_id,
                    'member_user_name' => $member->user_name,
                    'sponsor_id' => $member->sponsor_id,
                    'sponsor_name' => $member->sponsor_name,
                    'level' => $level,
                    'registration_date' => $member->registration_date,
                    'status' => $member->status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $sponsorId = $ancestor->sponsor_id;
                $level++;
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            UserUplineLevel::query()->insert($chunk);
        }
        $this->stats['upline_rows'] = count($rows);
    }

    private function importReleases(array $releases): void
    {
        $slotNo = 1;
        foreach (array_reverse($releases) as $r) {
            $at = $this->dt($r['RELEASED']);
            $count = max(1, (int) $r['SLOTS CREATED']);
            $mode = stripos($r['MODE'], 'auto') !== false ? 'auto' : 'manual';
            $first = $slotNo;

            for ($k = 0; $k < $count; $k++, $slotNo++) {
                $capacity = NftSchedule::query()->find($slotNo)?->nfts_per_slot;
                if (! $capacity) {
                    throw new RuntimeException("No NFT schedule for slot {$slotNo}.");
                }
                NftSlot::query()->create([
                    'slot_number' => $slotNo,
                    'slot_code' => $this->code($slotNo),
                    'total_nfts' => $capacity,
                    'sold_nfts' => 0,
                    'status' => 'Open',
                    'release_mode' => $mode,
                    'released_by' => $r['ADMIN ID'],
                    'released_at' => $at,
                ]);
            }

            NftRelease::query()->create([
                'mode' => $mode,
                'slots_created' => $count,
                'slot_range' => $count === 1 ? $this->code($first) : $this->code($first).' - '.$this->code($slotNo - 1),
                'admin_id' => $r['ADMIN ID'],
                'released_at' => $at,
            ]);
        }
    }

    private function importKyc(array $kycs): void
    {
        foreach ($kycs as $k) {
            $status = $this->reviewStatus($k['KYC Status']);
            KycDetail::query()->create([
                'user_id' => $k['User ID'],
                'user_name' => trim($k['User Name']),
                'email' => strtolower(trim($k['E-mail'])),
                'bank_name' => trim($k['Bank Name']),
                'account_holder_name' => trim($k['Account Holder Name']),
                'account_number' => trim($k['Account Number']),
                'ifsc_code' => strtoupper(trim($k['IFSC Code'])),
                'upi_id' => trim($k['UPI ID']),
                'status' => $status,
                'admin_remark' => $status === 'Success' ? 'Verified' : null,
                'verified_by' => $status === 'Pending' ? null : self::ROOT_ADMIN,
                'submitted_at' => $this->dt($k['Last Submitted']),
                'verified_at' => $status === 'Pending' ? null : $this->dt($k['Verified On'] ?: $k['Last Submitted']),
            ]);
        }
    }

    private function replayDeposit(array $d, Carbon $at, WalletService $wallet): void
    {
        $status = $this->reviewStatus($d['Status']);
        $amount = (float) $d['Amount (Rs.)'];
        $deposit = Deposit::query()->create([
            'user_id' => $d['User ID'],
            'user_name' => trim($d['User Name']),
            'method' => 'UPI',
            'utr_no' => trim($d['UTR No.']),
            'amount' => $amount,
            'currency' => 'INR',
            'inr_equivalent' => $amount,
            'status' => $status,
            'remark' => 'Deposit',
            'admin_remark' => $status === 'Success' ? 'Approved & credited' : ($status === 'Rejected' ? 'Rejected by Admin' : null),
            'reviewed_by' => $status === 'Pending' ? null : self::ROOT_ADMIN,
            'reviewed_at' => $status === 'Pending' ? null : $at,
            'submitted_at' => $at,
        ]);

        if ($status === 'Success') {
            $wallet->credit($deposit->user_id, $amount, 'Deposit Credited', "UPI Ref: {$deposit->utr_no}", null, null, 'Recorded', $at);
        }
    }

    private function replayPurchase(array $r, Carbon $at, NftPurchaseService $purchases, WalletService $wallet): void
    {
        $qty = max(1, (int) $r['No. of NFT']);
        $this->ensureFunds($r['User ID'], 1000.0 * $qty, $at, $wallet);
        $purchases->buy($r['User ID'], (int) ltrim($r['Slot No.'], '0'), $qty, $at, true);
    }

    private function replayWithdrawal(array $w, Carbon $at, WalletService $wallet): void
    {
        $status = $this->reviewStatus($w['Status']);
        $amount = (float) $w['Amount (Rs.)'];
        $charge = (float) $w['Service Charge 5% (Rs.)'];
        $net = (float) $w['Net Withdrawal (Rs.)'];
        $kyc = KycDetail::query()->where('user_id', $w['User ID'])->first();

        $this->ensureFunds($w['User ID'], $amount, $at, $wallet);
        $wallet->debit($w['User ID'], $amount, 'Bank Withdrawal Request',
            'Gross ₹'.number_format($amount, 2).' (5% fee ₹'.number_format($charge, 2).', Net ₹'.number_format($net, 2).')',
            null, null, 'Recorded', $at);

        $withdrawal = Withdrawal::query()->create([
            'user_id' => $w['User ID'],
            'member_name' => trim($w['User Name']),
            'amount' => $amount,
            'service_charge_rate' => $amount > 0 ? round($charge / $amount * 100, 2) : 5,
            'service_charge' => $charge,
            'net_amount' => $net,
            'kyc_snapshot' => $kyc ? [
                'bank_name' => $kyc->bank_name,
                'account_holder_name' => $kyc->account_holder_name,
                'account_number' => $kyc->account_number,
                'ifsc_code' => $kyc->ifsc_code,
                'upi_id' => $kyc->upi_id,
            ] : null,
            'status' => $status,
            'admin_remark' => $status === 'Success' ? 'Settled to bank' : ($status === 'Rejected' ? 'Rejected & refunded' : null),
            'reviewed_by' => $status === 'Pending' ? null : self::ROOT_ADMIN,
            'requested_at' => $at,
            'reviewed_at' => $status === 'Pending' ? null : $at,
        ]);

        if ($status === 'Rejected') {
            $wallet->credit($w['User ID'], $amount, 'Withdrawal Refund', "Refund for rejected withdrawal #{$withdrawal->id}", null, null, 'Recorded', $at);
        }
    }

    /**
     * The exports hold no record of admin wallet credits, so when a member needs more than the
     * replayed history gives them, the gap is credited just before the debit and labelled as such.
     */
    private function ensureFunds(string $userId, float $needed, Carbon $at, WalletService $wallet): void
    {
        $balance = (float) User::query()->where('user_id', $userId)->value('ewallet_balance');
        if ($balance + 0.0001 < $needed) {
            $gap = round($needed - $balance, 2);
            $wallet->credit($userId, $gap, 'Admin Wallet Credit', 'Imported: earlier wallet credit not itemised in the CSV export', null, null, 'Recorded', $at->copy()->subSecond());
            $this->stats['topups'][$userId] = ($this->stats['topups'][$userId] ?? 0) + $gap;
        }
    }

    /** Make balances and totals equal the CSV; status and activation date too. */
    private function finalise(array $byId, WalletService $wallet): void
    {
        $now = Carbon::now(self::TZ);
        foreach ($byId as $id => $u) {
            $user = User::query()->where('user_id', $id)->first();

            $this->stats['li_diff'][$id] = round((float) $u['Level Income (Rs.)'] - (float) $user->level_income_total, 2);
            $this->stats['reward_diff'][$id] = round((float) $u['Rewards (Rs.)'] - (float) $user->rewards_total, 2);

            $diff = round((float) $u['E-Wallet Balance (Rs.)'] - (float) $user->ewallet_balance, 2);
            if (abs($diff) >= 0.01) {
                $diff > 0
                    ? $wallet->credit($id, $diff, 'Admin Wallet Credit', 'Imported: balance brought in line with the CSV export', null, null, 'Recorded', $now)
                    : $wallet->debit($id, -$diff, 'Admin Wallet Debit', 'Imported: balance brought in line with the CSV export', null, null, 'Recorded', $now);
                $this->stats['reconcile'][$id] = $diff;
            }

            $update = [
                'level_income_total' => (float) $u['Level Income (Rs.)'],
                'rewards_total' => (float) $u['Rewards (Rs.)'],
            ];
            if ($id !== self::ROOT_ADMIN) {
                $update['status'] = in_array($u['Account Status'], ['Active', 'Pending', 'Suspended'], true) ? $u['Account Status'] : 'Pending';
                $update['activation_date'] = $this->date($u['ID Activation Date']);
            }
            User::query()->where('user_id', $id)->update($update);
            UserUplineLevel::query()->where('member_user_id', $id)->update(['status' => $update['status'] ?? 'Pending']);
        }
    }

    private function report(array $byId): void
    {
        $this->info('Import finished.');
        $this->line('Upline rows built: '.$this->stats['upline_rows']);
        foreach (['users', 'nft_slots', 'nft_releases', 'nft_purchases', 'level_incomes', 'maturity_payouts', 'maturity_allocations', 'reward_claims', 'deposits', 'withdrawals', 'kyc_details', 'ewallet_transactions'] as $t) {
            $this->line(str_pad($t, 22).DB::table($t)->count());
        }

        $li = array_filter($this->stats['li_diff'] ?? [], fn ($v) => abs($v) >= 0.01);
        $this->line('Level income totals differing from the CSV before alignment: '.count($li));
        foreach ($li as $id => $v) {
            $this->line("  {$id} {$byId[$id]['User Name']}: CSV − replay = {$v}");
        }
        $rw = array_filter($this->stats['reward_diff'] ?? [], fn ($v) => abs($v) >= 0.01);
        $this->line('Reward totals differing from the CSV before alignment: '.count($rw));
        foreach ($rw as $id => $v) {
            $this->line("  {$id} {$byId[$id]['User Name']}: CSV − replay = {$v}");
        }
        $this->line('Funding credits added before a purchase/withdrawal: '.count($this->stats['topups'] ?? []).' members, ₹'.number_format(array_sum($this->stats['topups'] ?? []), 2));
        $rec = $this->stats['reconcile'] ?? [];
        $this->line('Final balance adjustments to match CSV: '.count($rec).' members, net ₹'.number_format(array_sum($rec), 2));
        foreach ($rec as $id => $v) {
            $this->line("  {$id} {$byId[$id]['User Name']}: ".($v > 0 ? '+' : '').$v);
        }
    }

    private function validate(array $users, array $byId, array $incomeRows, array $deposits, array $withdrawals, array $kycs): void
    {
        if (! isset($byId[self::ROOT_ADMIN])) {
            throw new RuntimeException('users_master has no row for '.self::ROOT_ADMIN.'.');
        }
        $emails = [];
        foreach ($users as $u) {
            $sponsor = $this->nullable($u['Sponsor ID']);
            if ($sponsor && ! isset($byId[$sponsor])) {
                throw new RuntimeException("{$u['User ID']} has unknown sponsor {$sponsor}.");
            }
            $e = strtolower(trim($u['E-mail']));
            if (isset($emails[$e])) {
                throw new RuntimeException("Duplicate e-mail {$e}.");
            }
            $emails[$e] = true;
        }
        foreach ([[$incomeRows, 'level income'], [$deposits, 'deposits'], [$withdrawals, 'withdrawals'], [$kycs, 'KYC']] as [$rows, $name]) {
            foreach ($rows as $r) {
                if (! isset($byId[$r['User ID']])) {
                    throw new RuntimeException("Unknown user {$r['User ID']} in {$name}.");
                }
            }
        }
    }

    private function readCsv(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Missing file: {$path}");
        }
        $fh = fopen($path, 'r');
        $header = fgetcsv($fh, escape: '\\');
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $header = array_map('trim', $header);
        $rows = [];
        while (($line = fgetcsv($fh, escape: '\\')) !== false) {
            if ($line === [null] || count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = array_combine($header, array_map('trim', array_pad($line, count($header), '')));
        }
        fclose($fh);

        return $rows;
    }

    private function dt(string $value): Carbon
    {
        return Carbon::createFromFormat('j M Y, g:i a', trim($value), self::TZ)->second(0);
    }

    private function date(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || $value === '—' || $value === '-') {
            return null;
        }

        return Carbon::createFromFormat('d M Y', $value, self::TZ)->toDateString();
    }

    private function nullable(string $value, array $alsoNull = []): ?string
    {
        $value = trim($value);

        return ($value === '' || $value === '—' || $value === '-' || in_array($value, $alsoNull, true)) ? null : $value;
    }

    private function reviewStatus(string $s): string
    {
        return match (strtolower(trim($s))) {
            'paid', 'success', 'approved', 'verified' => 'Success',
            'rejected' => 'Rejected',
            default => 'Pending',
        };
    }

    private function code(int $slot): string
    {
        return str_pad((string) $slot, 7, '0', STR_PAD_LEFT);
    }
}
