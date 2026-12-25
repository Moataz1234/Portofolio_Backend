<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class AboutProfile extends Model
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;

    protected $fillable = [
        'tenant_id',
        'badge',
        'heading',
        'bio',
        'primary_cta',
        'secondary_cta',
        'trust_strip',
        'stats',
        'experience_title',
        'experience',
        'skills_title',
        'skills',
    ];

    public array $translatable = [
        'badge',
        'heading',
        'bio',
        'experience_title',
        'skills_title',
    ];

    protected function casts(): array
    {
        return [
            'primary_cta' => 'array',
            'secondary_cta' => 'array',
            'trust_strip' => 'array',
            'stats' => 'array',
            'experience' => 'array',
            'skills' => 'array',
        ];
    }
}
