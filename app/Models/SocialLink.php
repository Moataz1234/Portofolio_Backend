<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class SocialLink extends Model
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;

    protected $fillable = [
        'tenant_id',
        'platform',
        'label',
        'url',
        'show_in_hero',
        'show_in_footer',
        'is_active',
        'sort_order',
    ];

    public array $translatable = ['label'];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'show_in_hero' => 'boolean',
            'show_in_footer' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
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
