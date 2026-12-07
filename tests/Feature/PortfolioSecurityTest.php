<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\BlogSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class PortfolioSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_management_cannot_target_privileged_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'superAdmin', 'status' => 'active']);
        $this->actingAs($admin);
        $this->get(route('admin.user.show', $target->id))->assertNotFound();
        $this->patch(route('admin.user.status', ['type' => 'inactive', 'id' => $target->id]))->assertNotFound();
        $this->delete(route('admin.user.delete', $target->id))->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'active']);
    }

    public function test_admin_management_cannot_target_regular_users(): void
    {
        $admin = User::factory()->create(['role' => 'superAdmin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $this->actingAs($admin);
        $this->get(route('admin.admin.show', $target->id))->assertNotFound();
        $this->patch(route('admin.admin.status', ['type' => 'inactive', 'id' => $target->id]))->assertNotFound();
        $this->delete(route('admin.admin.delete', $target->id))->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'active']);
    }

    public function test_status_changes_require_patch_and_allowlisted_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $this->actingAs($admin);
        $url = route('admin.user.status', ['type' => 'inactive', 'id' => $target->id]);
        $this->get($url)->assertStatus(405);
        $this->patch(route('admin.user.status', ['type' => 'invalid', 'id' => $target->id]))->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'active']);
        $this->patch($url)->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'inactive']);
    }

    public function test_login_response_has_baseline_security_headers(): void
    {
        $this->get('/login')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_demo_seeder_rejects_production(): void
    {
        $this->app->instance('env', 'production');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Demo accounts are restricted to local and testing environments.');
        $this->seed(UserSeeder::class);
    }

    public function test_demo_seeder_requires_explicit_password(): void
    {
        $old = getenv('DEMO_SEED_PASSWORD');
        putenv('DEMO_SEED_PASSWORD');
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Set DEMO_SEED_PASSWORD');
            $this->seed(UserSeeder::class);
        } finally {
            putenv($old === false ? 'DEMO_SEED_PASSWORD' : "DEMO_SEED_PASSWORD=$old");
        }
    }

    public function test_demo_accounts_use_synthetic_emails_and_hashed_passwords(): void
    {
        $old = getenv('DEMO_SEED_PASSWORD');
        $password = bin2hex(random_bytes(24));
        putenv("DEMO_SEED_PASSWORD=$password");
        try {
            $this->seed(UserSeeder::class);
            $admin = User::where('email', 'superadmin@example.test')->firstOrFail();
            $this->assertSame('superAdmin', $admin->role);
            $this->assertTrue(Hash::check($password, $admin->password));
            $this->assertNotSame($password, $admin->password);
            $this->assertNotNull($admin->email_verified_at);
            $this->assertFalse(Hash::check($password, User::where('email', 'admin@example.test')->firstOrFail()->password));
            $this->assertDatabaseHas('users', ['email' => 'user@example.test', 'role' => 'user']);
            $this->seed(BlogSeeder::class);
            $this->assertDatabaseHas('blogs', ['user_id' => $admin->id]);
        } finally {
            putenv($old === false ? 'DEMO_SEED_PASSWORD' : "DEMO_SEED_PASSWORD=$old");
        }
    }
}
