<?php

namespace Tests\Feature;

use App\Models\HealthyRecipe;
use App\Models\RecipeCategory;
use App\Models\User;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReleaseSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_csp_is_enforced_and_nonces_are_unique(): void
    {
        $first = $this->get('/login')->assertOk();
        $second = $this->get('/login')->assertOk();
        $firstPolicy = $first->headers->get('Content-Security-Policy');
        $secondPolicy = $second->headers->get('Content-Security-Policy');
        $this->assertNotNull($firstPolicy);
        $this->assertNotSame($firstPolicy, $secondPolicy);
        $this->assertStringContainsString("script-src-attr 'none'", $firstPolicy);
        $this->assertStringNotContainsString("'unsafe-eval'", $firstPolicy);
        preg_match("/script-src [^;]*'nonce-([^']+)'/", $firstPolicy, $matches);
        $this->assertNotEmpty($matches[1]);
        $this->assertStringNotContainsString("'unsafe-inline'", explode(';', strstr($firstPolicy, 'script-src '))[0]);
        $this->assertNull($first->headers->get('Strict-Transport-Security'));
        $dom = new DOMDocument();
        @$dom->loadHTML($first->getContent(), LIBXML_NONET);
        foreach ($dom->getElementsByTagName('script') as $script) {
            if (!$script->hasAttribute('src')) {
                $this->assertSame($matches[1], $script->getAttribute('nonce'));
            }
        }
        $this->assertStringNotContainsString('fonts.bunny.net', $first->getContent());
    }

    public function test_https_response_includes_hsts(): void
    {
        $this->get('https://localhost/login')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_public_recipe_json_does_not_expose_author_email(): void
    {
        $author = User::factory()->create(['role' => 'admin']);
        $category = RecipeCategory::create(['name' => 'Demo category']);
        HealthyRecipe::create([
            'title' => 'Demo recipe', 'description' => 'Synthetic content',
            'recipe_category_id' => $category->id, 'user_id' => $author->id,
        ]);
        $this->getJson('/healthy-recipes', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('recipes.0.user.firstName', $author->firstName)
            ->assertJsonMissingPath('recipes.0.user.email')
            ->assertJsonMissingPath('recipes.0.user.status')
            ->assertJsonMissingPath('recipes.0.user.terms_accepted');
    }

    public function test_user_search_is_role_scoped_and_minimizes_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'firstName' => 'Match']);
        $doctor = User::factory()->create(['role' => 'doctor', 'firstName' => 'Match']);
        $this->actingAs($admin)->getJson('/userSearch/Match')
            ->assertOk()->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.id', $doctor->id)
            ->assertJsonMissingPath('users.0.password')
            ->assertJsonMissingPath('users.0.terms_accepted');
    }
}
