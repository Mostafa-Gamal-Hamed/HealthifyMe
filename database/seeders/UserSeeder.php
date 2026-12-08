<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo accounts are restricted to local and testing environments.');
        }

        $password = getenv('DEMO_SEED_PASSWORD');
        if (!is_string($password) || strlen($password) < 16) {
            throw new RuntimeException('Set DEMO_SEED_PASSWORD to a unique local-only password of at least 16 characters.');
        }

        foreach (['superAdmin', 'admin', 'doctor', 'user'] as $role) {
            User::create([
                'firstName' => 'Demo',
                'lastName' => $role,
                'email' => strtolower($role).'@example.test',
                'email_verified_at' => now(),
                'password' => Hash::make($role === 'superAdmin' ? $password : Str::random(48)),
                'role' => $role,
                'terms_accepted' => true,
                'status' => in_array($role, ['superAdmin', 'admin'], true) ? 'active' : 'inactive',
            ]);
        }
    }
}
