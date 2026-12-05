<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Str;

class Author extends Model
{
    public function seoSetting(): MorphOne
    {
        return $this->morphOne(SeoSetting::class, 'seoable');
    }
    protected $fillable = ['name', 'slug', 'email', 'image', 'bio', 'designation', 'social_links', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'social_links' => 'array'];
    }

    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public static function slugFrom(string $name): string
    {
        return Str::slug($name) ?: 'author';
    }

    protected static function booted()
    {
        $flushCaches = function () {
            foreach (['frontend.home.payload', 'admin.dashboard.payload', 'sitemap.data', 'sitemap.xml.payload'] as $key) {
                \Illuminate\Support\Facades\Cache::forget($key);
            }
        };

        static::saved($flushCaches);
        static::deleted($flushCaches);
    }
}
