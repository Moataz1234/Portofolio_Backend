<?php

namespace App\Http\Resources\Api\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AboutProfileAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'badge' => $this->getTranslations('badge'),
            'heading' => $this->getTranslations('heading'),
            'bio' => $this->getTranslations('bio'),
            'primary_cta' => $this->primary_cta ?? [
                'label' => ['en' => 'Get in touch', 'ar' => 'تواصل معي'],
                'href' => '/contact',
            ],
            'secondary_cta' => $this->secondary_cta ?? [
                'label' => ['en' => 'Download Resume', 'ar' => 'تحميل السيرة الذاتية'],
                'href' => '/api/v1/cv/download',
            ],
            'trust_strip' => $this->trust_strip ?? [
                'label' => ['en' => '', 'ar' => ''],
                'note' => ['en' => '', 'ar' => ''],
                'clients' => [],
            ],
            'stats' => $this->stats ?? [],
            'experience_title' => $this->getTranslations('experience_title'),
            'experience' => $this->experience ?? [],
            'skills_title' => $this->getTranslations('skills_title'),
            'skills' => $this->skills ?? [],
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
