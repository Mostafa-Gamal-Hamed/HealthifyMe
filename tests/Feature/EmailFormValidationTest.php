<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailFormValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_profile_email_renders_the_form_without_changing_the_user(): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->only(['firstName', 'lastName', 'email', 'email_verified_at']);

        $this->actingAs($user)->post(route('profile.update'), [
            '_method' => 'PATCH',
            'firstName' => 'Edited',
            'lastName' => 'Name',
            'email' => 'css/app.css',
        ])->assertStatus(422)
            ->assertHeaderMissing('Location')
            ->assertViewIs('profile.edit')
            ->assertViewHas('errors', fn ($errors) => $errors->has('email'))
            ->assertSee('profile-update-email-error')
            ->assertSee('css/app.css')
            ->assertSee('Edited');

        $this->assertEquals($before, $user->fresh()->only(array_keys($before)));
    }

    public function test_invalid_newsletter_email_can_be_corrected_without_a_redirect_loop(): void
    {
        $url = route('newsletter.store');
        $this->from('/')->post($url, ['email' => 'css/app.css'])
            ->assertStatus(422)
            ->assertHeaderMissing('Location')
            ->assertViewIs('newsletter.subscribe')
            ->assertViewHas('errors', fn ($errors) => $errors->has('email'))
            ->assertSee('newsletter-email-error')
            ->assertSee('css/app.css');

        $this->assertDatabaseCount('newsletters', 0);

        $this->from($url)->post($url, ['email' => 'reader@example.test'])
            ->assertRedirect(route('/'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('newsletters', ['email' => 'reader@example.test']);
    }

    public function test_newsletter_keeps_the_original_success_redirect_and_rejects_duplicates(): void
    {
        $data = ['email' => 'subscriber@example.test'];
        $this->from('/home')->post(route('newsletter.store'), $data)
            ->assertRedirect('/home')
            ->assertSessionHas('success');

        $this->post(route('newsletter.store'), $data)
            ->assertStatus(422)
            ->assertViewHas('errors', fn ($errors) => $errors->has('email'));

        $this->assertDatabaseCount('newsletters', 1);
    }

    public function test_json_email_errors_keep_the_standard_validation_response(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patchJson(route('profile.update'), [
            'firstName' => 'Edited',
            'lastName' => 'Name',
            'email' => 'invalid',
        ])->assertStatus(422)->assertJsonValidationErrors('email');

        $this->postJson(route('newsletter.store'), ['email' => 'invalid'])
            ->assertStatus(422)->assertJsonValidationErrors('email');

        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertDatabaseCount('newsletters', 0);
    }

    public function test_non_email_profile_errors_keep_the_normal_redirect(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from(route('profile.edit'))->patch(route('profile.update'), [
            'lastName' => 'Name',
            'email' => $user->email,
        ])->assertRedirect(route('profile.edit'))->assertSessionHasErrors('firstName');
    }
}
