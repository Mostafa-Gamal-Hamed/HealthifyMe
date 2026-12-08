<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    protected function desc(): Attribute
    {
        return Attribute::make(
            get: static fn (?string $value): string => RichText::sanitize($value),
            set: static fn (?string $value): string => RichText::sanitize($value),
        );
    }

    protected $fillable = [
        'title',
        'slug',
        'image',
        'desc',
        'user_id',
    ];

    // Relationship
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function likes()
    {
        return $this->hasMany(BlogLike::class);
    }

    public function getLikesCountAttribute()
    {
        return $this->likes()->where('status', 'like')->count();
    }

    public function getDislikesCountAttribute()
    {
        return $this->likes()->where('status', 'dislike')->count();
    }
}
