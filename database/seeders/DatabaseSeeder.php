<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlansSeeder::class);

        User::updateOrCreate(
            ['email' => 'admin@courseforge.test'],
            [
                'name' => 'Admin',
                'password' => Hash::make('admin123'),
                'role' => Role::Admin,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'demo@courseforge.test'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('demo123'),
                'role' => Role::User,
                'email_verified_at' => now(),
            ]
        );
    }
}
