<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PathTraversalTriageTest extends TestCase
{
    use RefreshDatabase;

    private string $fixture;
    private string $marker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = tempnam(sys_get_temp_dir(), 'healthifyme-fixture-');
        $this->marker = bin2hex(random_bytes(32));
        file_put_contents($this->fixture, $this->marker);
    }

    protected function tearDown(): void
    {
        if (isset($this->fixture)) {
            unlink($this->fixture);
        }
        parent::tearDown();
    }

    public function test_newsletter_rejects_file_path_and_still_accepts_valid_email(): void
    {
        $this->postJson(route('newsletter.store'), ['email' => $this->fixture])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email')
            ->assertDontSee($this->marker, false);
        $this->assertDatabaseCount('newsletters', 0);

        $this->from('/')->post(route('newsletter.store'), ['email' => 'subscriber@example.test'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');
        $this->assertDatabaseHas('newsletters', ['email' => 'subscriber@example.test']);
    }

    public function test_profile_email_rejects_file_path_without_changing_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patchJson(route('profile.update'), [
            'firstName' => $user->firstName,
            'lastName' => $user->lastName,
            'email' => $this->fixture,
        ])->assertUnprocessable()->assertJsonValidationErrors('email')
            ->assertDontSee($this->marker, false);
        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_profile_name_is_plain_data_not_a_file_reference(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch(route('profile.update'), [
            'firstName' => $this->fixture,
            'lastName' => 'Demo',
            'email' => $user->email,
        ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'))
            ->assertDontSee($this->marker, false);
        $this->assertSame($this->fixture, $user->fresh()->firstName);
        $this->get(route('profile.edit'))->assertOk()->assertDontSee($this->marker, false);
    }

    public function test_diet_text_is_stored_as_data_and_cannot_change_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.diet'), [
            'age' => 30,
            'weight' => 70,
            'height' => 170,
            'gender' => 'male',
            'activity_level' => 'moderate',
            'workout_hours_per_week' => 2,
            'bodyFat' => 20,
            'bodyWater' => 55,
            'target' => 'weight stabilization',
            'diseases' => $this->fixture,
            'treatment' => 'Synthetic text only',
            'user_id' => $other->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'))
            ->assertDontSee($this->marker, false);
        $this->assertDatabaseHas('diet_infos', [
            'user_id' => $user->id,
            'diseases' => $this->fixture,
        ]);
        $this->assertDatabaseMissing('diet_infos', ['user_id' => $other->id]);
        $this->get(route('profile.edit'))->assertOk()->assertDontSee($this->marker, false);
    }

    public function test_diet_form_rejects_values_incompatible_with_schema(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('profile.diet'), [
            '_method' => 'PATCH',
            'age' => 30,
            'weight' => 70,
            'height' => 170,
            'gender' => $this->fixture,
            'activity_level' => 'moderate',
            'workout_hours_per_week' => 2.5,
            'bodyFat' => 101,
            'bodyWater' => -1,
            'target' => 'weight stabilization',
            'diseases' => 'Synthetic text',
            'treatment' => 'Synthetic text',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['gender', 'workout_hours_per_week', 'bodyFat', 'bodyWater'])
            ->assertDontSee($this->marker, false);

        $this->assertDatabaseCount('diet_infos', 0);
    }

    public function test_browser_method_override_preserves_valid_profile_update(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('profile.edit'))->post(route('profile.update'), [
            '_method' => 'PATCH',
            'firstName' => 'Demo',
            'lastName' => 'User',
            'email' => $user->email,
        ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
        $this->assertSame('Demo', $user->fresh()->firstName);
    }

    public function test_diet_target_rejects_file_path_and_accepts_only_supported_goals(): void
    {
        $user = User::factory()->create();
        $data = [
            '_method' => 'PATCH',
            'age' => 30,
            'weight' => 70,
            'height' => 170,
            'gender' => 'male',
            'activity_level' => 'moderate',
            'workout_hours_per_week' => 2,
            'bodyFat' => 20,
            'bodyWater' => 55,
            'diseases' => 'Synthetic text',
            'treatment' => 'Synthetic text',
        ];
        $this->actingAs($user)->postJson(route('profile.diet'), $data + ['target' => $this->fixture])
            ->assertUnprocessable()->assertJsonValidationErrors('target')
            ->assertDontSee($this->marker, false);
        $this->assertDatabaseCount('diet_infos', 0);

        foreach (['weight loss', 'weight stabilization', 'weight gain', 'increased muscle'] as $goal) {
            $this->from(route('profile.edit'))->post(route('profile.diet'), $data + ['target' => $goal])
                ->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
            $this->assertDatabaseHas('diet_infos', ['user_id' => $user->id, 'target' => $goal]);
        }
        $this->get(route('profile.edit'))->assertOk()->assertDontSee($this->marker, false);
        $this->assertDatabaseCount('diet_infos', 1);
    }

    public function test_invalid_weight_browser_redirect_displays_validation_error_without_file_content(): void
    {
        $user = User::factory()->create();
        $data = [
            '_method' => 'PATCH',
            'age' => 30,
            'weight' => $this->fixture,
            'height' => 170,
            'gender' => 'male',
            'activity_level' => 'moderate',
            'workout_hours_per_week' => 2,
            'bodyFat' => 20,
            'bodyWater' => 55,
            'target' => 'weight stabilization',
            'diseases' => 'Synthetic text',
            'treatment' => 'Synthetic text',
        ];

        $this->actingAs($user)->from(route('profile.edit'))->post(route('profile.diet'), $data)
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('weight')
            ->assertDontSee($this->marker, false);
        $this->get(route('profile.edit'))->assertOk()
            ->assertSee('id="profile-diet-weight-error"', false)
            ->assertDontSee($this->marker, false);
        $this->assertDatabaseCount('diet_infos', 0);

        $data['weight'] = 70;
        $this->from(route('profile.edit'))->post(route('profile.diet'), $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
        $this->assertDatabaseHas('diet_infos', ['user_id' => $user->id, 'weight' => 70]);
        $this->get(route('profile.edit'))->assertOk()
            ->assertDontSee('id="profile-diet-weight-error"', false);
    }

}
