<?php

namespace App\Models;

use App\Enums\ServiceIcon;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Translatable\HasTranslations;

class Service extends Model
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;

    protected $fillable = [
        'tenant_id',
        'slug',
        'number',
        'icon',
        'category_slug',
        'category',
        'badge',
        'title',
        'description',
        'tags',
        'deliverables',
        'timeline',
        'href',
        'featured',
        'is_active',
        'sort_order',
    ];

    public array $translatable = [
        'category',
        'badge',
        'title',
        'description',
        'tags',
        'deliverables',
        'timeline',
    ];

    protected function casts(): array
    {
        return [
            'icon' => ServiceIcon::class,
            'featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function form(): HasOne
    {
        return $this->hasOne(ServiceForm::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ServiceFormSubmission::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
