<?php

namespace App\Models;

use App\Enums\ProjectTemplateType;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class Project extends Model implements HasMedia
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;
    use InteractsWithMedia;
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'project_category_id',
        'slug',
        'template_type',
        'category_label',
        'title',
        'description',
        'content',
        'quote',
        'quote_author',
        'quote_author_role',
        'metrics',
        'chapters',
        'blocks',
        'theme_settings',
        'tags',
        'fallback_image',
        'client_name',
        'project_year',
        'live_url',
        'github_url',
        'featured',
        'is_published',
        'sort_order',
    ];

    public array $translatable = [
        'category_label',
        'title',
        'description',
        'content',
        'quote',
        'quote_author_role',
        'metrics',
        'tags',
        'client_name',
    ];

    protected function casts(): array
    {
        return [
            'template_type' => ProjectTemplateType::class,
            'chapters' => 'array',
            'blocks' => 'array',
            'theme_settings' => 'array',
            'featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('thumbnail')->singleFile();
        $this->addMediaCollection('gallery');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('featured', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
