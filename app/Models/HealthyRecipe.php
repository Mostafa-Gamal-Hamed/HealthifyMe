<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class HealthyRecipe extends Model
{
    protected function description(): Attribute
    {
        return Attribute::make(
            get: static fn (?string $value): string => RichText::sanitize($value),
            set: static fn (?string $value): string => RichText::sanitize($value),
        );
    }

    protected $fillable = [
        'title',
        'description',
        'calories',
        'protein',
        'carbs',
        'fats',
        'images',
        'video',
        'recipe_category_id',
        'user_id'
    ];

    public function category()
    {
        return $this->belongsTo(RecipeCategory::class, 'recipe_category_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
