<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DastUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!app()->environment('dast')) {
            throw new RuntimeException(
                'DAST seeder is restricted to the DAST environment.'
            );
        }

        $email = getenv('ZAP_USERNAME');
        $password = getenv('ZAP_PASSWORD');

        if (!$email || !$password) {
            throw new RuntimeException(
                'Missing DAST credentials.'
            );
        }

        User::create([
            'firstName' => 'ZAP',
            'lastName' => 'Test',
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make($password),
            'role' => 'user',
            'terms_accepted' => true,
            'status' => 'active',
        ]);
    }
}
