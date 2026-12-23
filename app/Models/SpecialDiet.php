<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class SpecialDiet extends Model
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
        'images',
        'user_id',
    ];

    // Relationship
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rating()
    {
        return $this->hasMany(Rating::class);
    }
}
