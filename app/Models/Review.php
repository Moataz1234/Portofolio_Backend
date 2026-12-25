<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class Review extends Model implements HasMedia
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;
    use InteractsWithMedia;

    protected $fillable = [
        'tenant_id',
        'author_name',
        'author_role',
        'company',
        'tag',
        'rating',
        'quote',
        'avatar_path',
        'source',
        'is_featured',
        'is_published',
        'sort_order',
    ];

    public array $translatable = [
        'author_name',
        'author_role',
        'tag',
        'quote',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')->singleFile();
    }

    public function resolvedAvatarUrl(): ?string
    {
        $mediaUrl = $this->getFirstMediaUrl('avatar');
        if ($mediaUrl) {
            if (str_starts_with($mediaUrl, 'http://') || str_starts_with($mediaUrl, 'https://')) {
                return $mediaUrl;
            }

            return rtrim((string) config('app.url'), '/').'/'.ltrim($mediaUrl, '/');
        }

        if (! $this->avatar_path) {
            return null;
        }

        if (str_starts_with($this->avatar_path, '/storage/')) {
            return rtrim((string) config('app.url'), '/').$this->avatar_path;
        }

        return $this->avatar_path;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
