<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_sno')->nullable()->index();
            $table->string('user_id', 30)->unique();
            $table->string('user_name', 120);
            $table->string('email', 160)->unique();
            $table->string('contact', 40)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['admin', 'member'])->default('member')->index();
            $table->string('sponsor_id', 30)->nullable()->index();
            $table->string('sponsor_name', 120)->nullable();
            $table->decimal('ewallet_balance', 14, 2)->default(0.00);
            $table->decimal('level_income_total', 14, 2)->default(0.00);
            $table->decimal('rewards_total', 14, 2)->default(0.00);
            $table->enum('status', ['Pending', 'Active', 'Suspended'])->default('Pending')->index();
            $table->date('registration_date')->nullable();
            $table->date('activation_date')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
