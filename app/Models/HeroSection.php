<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class HeroSection extends Model
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;

    protected $fillable = [
        'tenant_id',
        'typewriter_prefix',
        'typewriter_words',
        'primary_cta_label',
        'primary_cta_href',
        'secondary_cta_label',
        'secondary_cta_href',
        'intro_top_prefix',
        'intro_top_highlight',
        'intro_main_word',
        'intro_bottom_accent',
        'intro_vertical_list',
    ];

    public array $translatable = [
        'typewriter_prefix',
        'typewriter_words',
        'primary_cta_label',
        'secondary_cta_label',
        'intro_top_prefix',
        'intro_top_highlight',
        'intro_main_word',
        'intro_bottom_accent',
    ];

    protected function casts(): array
    {
        return [
            'intro_vertical_list' => 'array',
        ];
    }
}
