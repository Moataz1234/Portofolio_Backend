<?php

namespace App\Models;

use App\Enums\NewsVisualType;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class NewsPost extends Model implements HasMedia
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;
    use InteractsWithMedia;
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'news_category_id',
        'slug',
        'issue',
        'title',
        'excerpt',
        'highlights',
        'body',
        'tags',
        'visual_type',
        'visual_code',
        'read_time_minutes',
        'external_href',
        'is_published',
        'published_at',
        'sort_order',
    ];

    public array $translatable = [
        'title',
        'excerpt',
        'highlights',
        'body',
        'tags',
    ];

    protected function casts(): array
    {
        return [
            'visual_type' => NewsVisualType::class,
            'read_time_minutes' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class, 'news_category_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('published_at')->orderBy('id');
    }
}
