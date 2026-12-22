<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_upline_levels', function (Blueprint $table) {
            $table->id();
            $table->string('ancestor_user_id', 30)->index();
            $table->string('member_user_id', 30)->index();
            $table->string('member_user_name', 120);
            $table->string('sponsor_id', 30)->nullable();
            $table->string('sponsor_name', 120)->nullable();
            $table->unsignedTinyInteger('level')->index(); // 1..21
            $table->date('registration_date')->nullable();
            $table->enum('status', ['Pending', 'Active', 'Suspended'])->default('Pending')->index();
            $table->timestamps();

            $table->unique(['ancestor_user_id', 'member_user_id']);
        });

        Schema::create('ewallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 30)->index();
            $table->string('user_name', 120);
            $table->string('counterparty_user_id', 30)->nullable()->index();
            $table->string('counterparty_name', 120)->nullable();
            $table->enum('direction', ['Credit', 'Debit'])->index();
            $table->string('type', 60)->default('Wallet Transaction');
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2)->nullable();
            $table->string('audit_note', 255)->nullable();
            $table->string('status', 30)->default('Recorded')->index();
            $table->timestamp('occurred_at')->useCurrent()->index();
            $table->timestamps();
        });

        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 30)->index();
            $table->string('user_name', 120);
            $table->enum('method', ['UPI', 'USDT_BEP20'])->default('UPI')->index();
            $table->string('utr_no', 120);
            $table->decimal('amount', 14, 2);
            $table->string('currency', 10)->default('INR');
            $table->decimal('inr_equivalent', 14, 2);
            $table->enum('status', ['Pending', 'Success', 'Rejected'])->default('Pending')->index();
            $table->string('remark', 120)->default('Deposit');
            $table->string('admin_remark', 255)->nullable();
            $table->string('reviewed_by', 30)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_at')->useCurrent()->index();
            $table->timestamps();

            $table->unique(['method', 'utr_no']);
        });

        Schema::create('kyc_details', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 30)->unique();
            $table->string('user_name', 120);
            $table->string('email', 160)->nullable();
            $table->string('bank_name', 120);
            $table->string('account_holder_name', 120);
            $table->string('account_number', 30);
            $table->string('ifsc_code', 20);
            $table->string('upi_id', 120);
            $table->enum('status', ['Pending', 'Success', 'Rejected'])->default('Pending')->index();
            $table->string('admin_remark', 255)->nullable();
            $table->string('verified_by', 30)->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 30)->index();
            $table->string('member_name', 120);
            $table->decimal('amount', 14, 2);
            $table->decimal('service_charge_rate', 5, 2)->default(5.00);
            $table->decimal('service_charge', 14, 2);
            $table->decimal('net_amount', 14, 2);
            $table->json('kyc_snapshot')->nullable();
            $table->enum('status', ['Pending', 'Success', 'Rejected'])->default('Pending')->index();
            $table->string('admin_remark', 255)->nullable();
            $table->string('reviewed_by', 30)->nullable();
            $table->timestamp('requested_at')->useCurrent()->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('nft_schedules', function (Blueprint $table) {
            $table->unsignedInteger('slot_number')->primary();
            $table->unsignedInteger('nfts_per_slot');
            $table->unsignedInteger('total_nfts');
            $table->unsignedInteger('matures_at_slot');
            $table->decimal('unit_price', 12, 2)->default(1000.00);
            $table->decimal('return_per_nft', 12, 2)->default(1100.00);
        });

        Schema::create('nft_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('slot_number')->unique();
            $table->string('slot_code', 20)->unique();
            $table->unsignedInteger('total_nfts');
            $table->unsignedInteger('sold_nfts')->default(0);
            $table->enum('status', ['Open', 'Sold Out'])->default('Open')->index();
            $table->enum('release_mode', ['manual', 'auto'])->default('manual');
            $table->string('released_by', 30)->nullable();
            $table->timestamp('released_at')->useCurrent();
            $table->timestamp('sold_out_at')->nullable();
            $table->timestamps();
        });

        Schema::create('nft_releases', function (Blueprint $table) {
            $table->id();
            $table->enum('mode', ['manual', 'auto'])->default('manual');
            $table->unsignedInteger('slots_created')->default(1);
            $table->string('slot_range', 60)->nullable();
            $table->string('admin_id', 30);
            $table->timestamp('released_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('nft_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 30)->index();
            $table->string('user_name', 120);
            $table->unsignedInteger('slot_number')->index();
            $table->string('slot_code', 20)->index();
            $table->unsignedInteger('nft_index'); // 1..nfts_per_slot within that slot
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(1000.00);
            $table->decimal('total_amount', 12, 2)->default(1000.00);
            $table->decimal('self_bonus_amount', 12, 2)->default(100.00);
            $table->unsignedInteger('maturity_slot_number')->index();
            $table->enum('status', ['Active', 'Matured'])->default('Active')->index();
            $table->date('ist_purchase_date')->index();
            $table->timestamp('purchased_at')->useCurrent()->index();
            $table->timestamp('matured_at')->nullable();
            $table->timestamps();
        });

        Schema::create('level_incomes', function (Blueprint $table) {
            $table->id();
            $table->string('beneficiary_user_id', 30)->index();
            $table->string('beneficiary_name', 120)->nullable();
            $table->string('buyer_user_id', 30)->index();
            $table->string('buyer_name', 120);
            $table->foreignId('nft_purchase_id')->nullable()->constrained('nft_purchases')->nullOnDelete();
            $table->unsignedInteger('slot_number')->index();
            $table->string('slot_code', 20)->index();
            $table->unsignedInteger('nft_count')->default(1);
            $table->unsignedTinyInteger('level')->index(); // 1..21
            $table->decimal('rate_percent', 5, 2);
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['Pending', 'Locked', 'Paid'])->default('Pending')->index();
            $table->unsignedInteger('bound_maturity_slot')->nullable()->index();
            $table->foreignId('bound_purchase_id')->nullable();
            $table->date('ist_achievement_date')->index();
            $table->timestamp('achievement_at')->useCurrent();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('maturity_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 30)->index();
            $table->string('user_name', 120);
            $table->unsignedInteger('origin_slot_number')->index();
            $table->unsignedInteger('maturity_slot_number')->index();
            $table->unsignedInteger('nft_count')->default(1);
            $table->decimal('principal_amount', 14, 2);
            $table->decimal('self_bonus_amount', 14, 2);
            $table->decimal('level_income_released', 14, 2)->default(0.00);
            $table->decimal('rewards_released', 14, 2)->default(0.00);
            $table->decimal('total_credited', 14, 2);
            $table->enum('status', ['Paid', 'Pending'])->default('Paid');
            $table->timestamp('paid_at')->useCurrent()->index();
            $table->timestamps();
        });

        Schema::create('maturity_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maturity_payout_id')->constrained('maturity_payouts')->cascadeOnDelete();
            $table->string('receiver_user_id', 30)->index();
            $table->string('receiver_name', 120);
            $table->string('contributor_user_id', 30)->index();
            $table->string('contributor_name', 120);
            $table->unsignedInteger('origin_slot_number');
            $table->unsignedInteger('maturity_slot_number');
            $table->decimal('amount', 14, 2);
            $table->enum('status', ['Completed', 'Paid'])->default('Completed');
            $table->timestamp('allocated_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('reward_milestones', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sort_order');
            $table->string('label', 60);
            $table->decimal('target_business', 16, 2);
            $table->decimal('reward_amount', 14, 2);
            $table->unsignedInteger('required_active_directs')->default(5);
            $table->timestamps();
        });

        Schema::create('reward_claims', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 30)->index();
            $table->foreignId('reward_milestone_id')->constrained('reward_milestones')->cascadeOnDelete();
            $table->decimal('direct_business_at_claim', 16, 2);
            $table->decimal('reward_amount', 14, 2);
            $table->enum('status', ['Held', 'Paid'])->default('Held')->index();
            $table->foreignId('maturity_payout_id')->nullable()->constrained('maturity_payouts')->nullOnDelete();
            $table->timestamp('earned_at')->useCurrent();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'reward_milestone_id']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 30)->unique();
            $table->string('user_id', 30)->index();
            $table->string('user_name', 120);
            $table->string('subject', 180);
            $table->text('message');
            $table->enum('status', ['Open', 'Answered', 'Closed'])->default('Open')->index();
            $table->text('admin_reply')->nullable();
            $table->string('replied_by', 30)->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('reward_claims');
        Schema::dropIfExists('reward_milestones');
        Schema::dropIfExists('maturity_allocations');
        Schema::dropIfExists('maturity_payouts');
        Schema::dropIfExists('level_incomes');
        Schema::dropIfExists('nft_purchases');
        Schema::dropIfExists('nft_releases');
        Schema::dropIfExists('nft_slots');
        Schema::dropIfExists('nft_schedules');
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('kyc_details');
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('ewallet_transactions');
        Schema::dropIfExists('user_upline_levels');
    }
};
