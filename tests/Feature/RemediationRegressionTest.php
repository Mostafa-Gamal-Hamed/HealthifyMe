<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Mail\ReceivedMessage;
use App\Models\AskForDiet;
use App\Models\Blog;
use App\Models\SpecialDiet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemediationRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_requires_explicit_admin_role_for_administrative_view(): void
    {
        foreach (['user', 'doctor', 'unexpected', 'admin', 'superAdmin'] as $role) {
            $this->actingAs(User::factory()->make(['role' => $role]));
            $expected = in_array($role, ['admin', 'superAdmin'], true) ? 'admin.home' : 'user.home';
            $this->assertSame($expected, app(HomeController::class)->home()->name());
        }
    }

    public function test_missing_public_records_return_not_found(): void
    {
        $this->getJson('/food/99999')->assertNotFound();
        $this->get('/foods/nonexistent-category')->assertNotFound();
        $this->get('/healthy-recipes/nonexistent-category')->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'user']));
        $this->postJson('/blog/like/99999')->assertNotFound();
        $this->postJson('/blog/disLike/99999')->assertNotFound();
    }

    public function test_blog_update_can_keep_its_slug_but_cannot_ignore_another_blog(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $first = Blog::create(['title' => 'First', 'slug' => 'first', 'desc' => '<p>First</p>', 'user_id' => $admin->id]);
        $second = Blog::create(['title' => 'Second', 'slug' => 'second', 'desc' => '<p>Second</p>', 'user_id' => $admin->id]);
        $this->actingAs($admin);

        $this->putJson(route('admin.blog.update', $first->id), [
            'title' => 'Updated', 'slug' => 'first', 'desc' => '<p>Updated</p>',
        ])->assertRedirect();
        $this->assertDatabaseHas('blogs', ['id' => $first->id, 'title' => 'Updated']);

        $this->putJson(route('admin.blog.update', $first->id), [
            'id' => $second->id, 'title' => 'Invalid', 'slug' => 'second', 'desc' => 'Invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->assertDatabaseHas('blogs', ['id' => $first->id, 'slug' => 'first']);
    }

    public function test_blog_creation_rejects_duplicate_slug_even_with_supplied_id(): void
    {
        Bus::fake();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $blog = Blog::create(['title' => 'Original', 'slug' => 'original', 'desc' => 'Original', 'user_id' => $admin->id]);
        $this->actingAs($admin)->postJson(route('admin.blog.store'), [
            'id' => $blog->id, 'title' => 'Duplicate', 'slug' => 'original', 'desc' => 'Duplicate',
        ])->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->assertDatabaseCount('blogs', 1);
        Bus::assertNothingDispatched();
    }

    public function test_only_expected_diet_request_is_removed_on_activation(): void
    {
        $actor = User::factory()->create(['role' => 'superAdmin', 'status' => 'active']);
        foreach (['user' => 'admin.user.status', 'admin' => 'admin.admin.status'] as $role => $route) {
            $target = User::factory()->create(['role' => $role, 'status' => 'inactive']);
            $ask = AskForDiet::create(['user_id' => $target->id, 'ask' => 'ask']);
            $change = AskForDiet::create(['user_id' => $target->id, 'ask' => 'change']);
            $this->actingAs($actor)->patch(route($route, ['type' => 'active', 'id' => $target->id]))->assertRedirect();
            $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'active']);
            $this->assertDatabaseMissing('ask_for_diets', ['id' => $ask->id]);
            $this->assertDatabaseHas('ask_for_diets', ['id' => $change->id]);
        }
    }

    public function test_special_diet_cannot_be_assigned_to_privileged_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'superAdmin']);
        $this->actingAs($admin)->postJson(route('admin.specialDiet.store', $target->id), [
            'name' => 'Demo diet', 'description' => 'Demo description', 'calories' => '1500', 'workouts' => 'Walking',
        ])->assertNotFound();
        $this->assertDatabaseCount('special_diets', 0);
    }

    public function test_special_diet_images_are_validated_and_replaced(): void
    {
        Storage::fake(config('filesystems.default'));
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'user']);
        $data = ['name' => 'Demo diet', 'description' => 'Demo description', 'calories' => '1500', 'workouts' => 'Walking'];
        $this->actingAs($admin);
        $this->postJson(route('admin.specialDiet.store', $target->id), $data + [
            'images' => [UploadedFile::fake()->create('not-image.txt', 1, 'text/plain')],
        ])->assertUnprocessable()->assertJsonValidationErrors('images.0');

        $this->post(route('admin.specialDiet.store', $target->id), $data + [
            'images' => [UploadedFile::fake()->image('first.png')],
        ])->assertRedirect();
        $diet = SpecialDiet::firstOrFail();
        $old = json_decode($diet->images, true)[0];
        Storage::assertExists($old);

        $this->put(route('admin.specialDiet.update', $diet->id), $data + [
            'images' => [UploadedFile::fake()->image('second.png')],
        ])->assertRedirect();
        $new = json_decode($diet->fresh()->images, true)[0];
        Storage::assertMissing($old);
        Storage::assertExists($new);
        $this->delete(route('admin.specialDiet.delete', $diet->id))->assertRedirect();
        Storage::assertMissing($new);
        $this->assertDatabaseMissing('special_diets', ['id' => $diet->id]);
    }

    public function test_configured_contact_notification_uses_only_configured_recipient(): void
    {
        Mail::fake();
        config(['services.contact.recipient' => 'owner@example.test']);
        $this->post(route('contact.store'), [
            'name' => 'Demo User', 'email' => 'visitor@example.test',
            'subject' => 'Demo', 'message' => 'Synthetic contact message.',
        ])->assertRedirect();
        Mail::assertSent(ReceivedMessage::class, function (ReceivedMessage $mail) {
            return $mail->hasTo('owner@example.test') && !$mail->hasTo('visitor@example.test');
        });
    }
}
