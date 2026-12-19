<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\FlushesTenantCache;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class SiteSetting extends Model implements HasMedia
{
    use BelongsToTenant;
    use FlushesTenantCache;
    use HasTranslations;
    use InteractsWithMedia;

    protected $fillable = [
        'tenant_id',
        'brand_name',
        'brand_short_name',
        'brand_initials',
        'brand_tagline',
        'footer_description',
        'availability_label',
        'is_available',
        'email',
        'phone',
        'location',
        'footer_cta_label',
        'footer_cta_href',
        'copyright',
        'section_meta',
    ];

    public array $translatable = [
        'brand_name',
        'brand_short_name',
        'brand_tagline',
        'footer_description',
        'availability_label',
        'location',
        'footer_cta_label',
        'copyright',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'section_meta' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('portrait')->singleFile();
        $this->addMediaCollection('cv')->singleFile()->useDisk('local');
    }

    public function getSectionMeta(string $section, string $lang = 'en', mixed $default = []): mixed
    {
        return data_get($this->section_meta, "{$section}.{$lang}", $default);
    }
}
