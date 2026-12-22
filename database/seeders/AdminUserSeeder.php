<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates the root admin (top of the sponsor tree) with a random password, printed once.
 * An existing admin is left unchanged.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->where('user_id', 'DGW2026000001')->exists()) {
            return;
        }

        $password = Str::password(16, symbols: false);

        User::query()->create([
            'user_id' => 'DGW2026000001',
            'user_name' => 'Administrator',
            'email' => 'admin@example.com',
            'contact' => '9000000000',
            'password' => Hash::make($password),
            'role' => 'admin',
            'status' => 'Active',
            'registration_date' => now('Asia/Kolkata')->toDateString(),
            'activation_date' => now('Asia/Kolkata')->toDateString(),
        ]);

        $this->command?->warn("Admin created. Login: DGW2026000001  Password: {$password}");
    }
}
