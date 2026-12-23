<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Diet extends Model
{
    protected function description(): Attribute
    {
        return Attribute::make(
            get: static fn (?string $value): string => RichText::sanitize($value),
            set: static fn (?string $value): string => RichText::sanitize($value),
        );
    }

    protected $fillable = [
        'name',
        'description',
        'calories',
        'protein',
        'carbs',
        'fats',
        'workouts',
        'image',
    ];

    // Relationships
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_diets', 'diet_id', 'user_id');
    }

    public function rating()
    {
        return $this->hasMany(Rating::class);
    }
}
