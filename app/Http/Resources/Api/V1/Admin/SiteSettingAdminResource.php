<?php

namespace App\Http\Resources\Api\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteSettingAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'brand_name' => $this->getTranslations('brand_name'),
            'brand_short_name' => $this->getTranslations('brand_short_name'),
            'brand_initials' => $this->brand_initials,
            'brand_tagline' => $this->getTranslations('brand_tagline'),
            'footer_description' => $this->getTranslations('footer_description'),
            'availability_label' => $this->getTranslations('availability_label'),
            'is_available' => (bool) $this->is_available,
            'email' => $this->email,
            'phone' => $this->phone,
            'location' => $this->getTranslations('location'),
            'footer_cta_label' => $this->getTranslations('footer_cta_label'),
            'footer_cta_href' => $this->footer_cta_href,
            'copyright' => $this->getTranslations('copyright'),
            'section_meta' => $this->section_meta,
            'media' => [
                'logo' => $this->getFirstMediaUrl('logo') ?: null,
                'portrait' => $this->getFirstMediaUrl('portrait') ?: null,
                'cv' => $this->hasMedia('cv') ? url('/api/v1/cv/download') : null,
            ],
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
