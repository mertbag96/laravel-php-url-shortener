<?php

namespace App\Models;

use Database\Factories\LinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $slug
 * @property string $url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $clicks_count
 */
#[Fillable(['slug', 'url'])]
class Link extends Model
{
    /** @use HasFactory<LinkFactory> */
    use HasFactory;

    /**
     * Slugs that would collide with the app's own routes.
     */
    public const array RESERVED_SLUGS = ['links', 'up', 'build', 'storage'];

    /**
     * @return HasMany<Click, $this>
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(Click::class);
    }

    /**
     * Generate a random 6-character slug that is not in use.
     */
    public static function generateUniqueSlug(): string
    {
        do {
            $slug = Str::lower(Str::random(6));
        } while (in_array($slug, self::RESERVED_SLUGS, true) || self::query()->where('slug', $slug)->exists());

        return $slug;
    }

    public function shortUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/'.$this->slug;
    }

    /**
     * The shape shared with the frontend as `LinkItem`.
     *
     * @return array{id: int, slug: string, url: string, short_url: string, clicks_count: int, created_at: string|null}
     */
    public function toItem(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'url' => $this->url,
            'short_url' => $this->shortUrl(),
            'clicks_count' => $this->clicks_count ?? $this->clicks()->count(),
            'created_at' => $this->created_at?->toJSON(),
        ];
    }
}
