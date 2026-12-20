<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Default development password for seeded accounts.
     * Documented for testing and local development purposes.
     */
    public const DEFAULT_DEV_PASSWORD = 'password123';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('UserSeeder skipped in production environment to protect existing accounts.');

            return;
        }

        // 1. Owner Account: sohib@rara.net
        User::firstOrCreate(
            ['email' => 'sohib@rara.net'],
            [
                'name' => 'Sohib Rara',
                'role' => UserRole::OWNER,
                'password' => Hash::make(self::DEFAULT_DEV_PASSWORD),
                'email_verified_at' => now(),
            ]
        );

        // 2. Admin Account: admin@rara.net
        User::firstOrCreate(
            ['email' => 'admin@rara.net'],
            [
                'name' => 'Admin Rara',
                'role' => UserRole::ADMIN,
                'password' => Hash::make(self::DEFAULT_DEV_PASSWORD),
                'email_verified_at' => now(),
            ]
        );
    }
}
