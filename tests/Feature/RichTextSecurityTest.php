<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Diet;
use App\Models\HealthyRecipe;
use App\Models\SpecialDiet;
use Tests\TestCase;

class RichTextSecurityTest extends TestCase
{
    public function test_rich_text_is_sanitized_on_write_and_read(): void
    {
        $input = '<p>Safe <strong>formatting</strong></p><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">Link</a>';

        foreach ([
            [new Blog(), 'desc'],
            [new Diet(), 'description'],
            [new HealthyRecipe(), 'description'],
            [new SpecialDiet(), 'description'],
        ] as [$model, $field]) {
            $model->setAttribute($field, $input);
            $this->assertSafe($model->getAttributes()[$field]);
            $model->setRawAttributes([$field => $input], true);
            $this->assertSafe($model->getAttribute($field));
        }
    }

    private function assertSafe(string $html): void
    {
        $this->assertStringContainsString('<strong>formatting</strong>', $html);
        $this->assertStringNotContainsString('<script', strtolower($html));
        $this->assertStringNotContainsString('onerror=', strtolower($html));
        $this->assertStringNotContainsString('javascript:', strtolower($html));
    }
}
