<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class StatItem extends Model
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;

    protected $fillable = [
        'tenant_id',
        'slot_key',
        'value',
        'suffix',
        'pad_zero',
        'accent_value',
        'title',
        'subtitle',
        'tags',
        'badge',
        'footnote',
        'cta_href',
        'cta_label',
        'sort_order',
    ];

    public array $translatable = [
        'title',
        'subtitle',
        'tags',
        'badge',
        'footnote',
        'cta_label',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'pad_zero' => 'boolean',
            'accent_value' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
