<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Database\Seeders\DastUserSeeder;
use RuntimeException;
use Tests\TestCase;

class DastUserSeederTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_seeder_is_blocked_in_production(): void
    {
        // Arrange
        $this->app->instance('env', 'production');

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'DAST seeder is restricted to the DAST environment.'
        );

        // Act
        (new DastUserSeeder())->run();
    }

    public function test_seeder_rejects_missing_username(): void
    {
        // Arrange
        $this->app->instance('env', 'dast');

        $oldUsername = getenv('ZAP_USERNAME');
        $oldPassword = getenv('ZAP_PASSWORD');

        putenv('ZAP_USERNAME');
        putenv('ZAP_PASSWORD=test-password');

        try {
            // Assert
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage(
                'Missing DAST credentials.'
            );

            // Act
            (new DastUserSeeder())->run();
        } finally {
            putenv($oldUsername === false
                ? 'ZAP_USERNAME'
                : "ZAP_USERNAME=$oldUsername");

            putenv($oldPassword === false
                ? 'ZAP_PASSWORD'
                : "ZAP_PASSWORD=$oldPassword");
        }
    }

    public function test_seeder_rejects_missing_password(): void
    {
        // Arrange
        $this->app->instance('env', 'dast');

        $oldUsername = getenv('ZAP_USERNAME');
        $oldPassword = getenv('ZAP_PASSWORD');

        putenv('ZAP_USERNAME=zaproxy@example.com');
        putenv('ZAP_PASSWORD');

        try {
            // Assert
            $this->expectException(RuntimeException::class);

            $this->expectExceptionMessage(
                'Missing DAST credentials.'
            );

            // Act
            (new DastUserSeeder())->run();
        } finally {
            putenv($oldUsername === false
                ? 'ZAP_USERNAME'
                : "ZAP_USERNAME=$oldUsername");

            putenv($oldPassword === false
                ? 'ZAP_PASSWORD'
                : "ZAP_PASSWORD=$oldPassword");
        }
    }

    public function test_seeder_creates_secure_dast_user(): void
    {
        // Verify database isolation
        $this->assertSame('sqlite', config('database.default'));

        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        $this->artisan('migrate', ['--force' => true])
            ->assertExitCode(0);

        // Arrange
        $this->app->instance('env', 'dast');

        $oldUsername = getenv('ZAP_USERNAME');
        $oldPassword = getenv('ZAP_PASSWORD');

        $email = 'zaproxy@example.com';
        $password = bin2hex(random_bytes(24));

        putenv("ZAP_USERNAME=$email");
        putenv("ZAP_PASSWORD=$password");

        try {
            // Act
            $this->seed(DastUserSeeder::class);

            $user = User::where('email', $email)->first();

            // Assert
            $this->assertNotNull($user);
            $this->assertSame('user', $user->role);
            $this->assertSame('active', $user->status);
            $this->assertNotNull($user->email_verified_at);

            $this->assertNotSame($password, $user->password);

            $this->assertTrue(
                Hash::check($password, $user->password)
            );
        } finally {
            putenv($oldUsername === false
                ? 'ZAP_USERNAME'
                : "ZAP_USERNAME=$oldUsername");

            putenv($oldPassword === false
                ? 'ZAP_PASSWORD'
                : "ZAP_PASSWORD=$oldPassword");
        }
    }
}
