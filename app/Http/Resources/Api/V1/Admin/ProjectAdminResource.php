<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Support\LocaleCompleteness;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $thumbnail = $this->getFirstMedia('thumbnail');

        $completeness = LocaleCompleteness::evaluate([
            $this->getTranslations('title'),
            $this->getTranslations('description'),
            $this->getTranslations('category_label'),
            $this->getTranslations('tags'),
        ]);

        return array_merge([
            'id' => $this->id,
            'project_category_id' => $this->project_category_id,
            'slug' => $this->slug,
            'template_type' => $this->template_type?->value ?? 'case_study',
            'category_label' => $this->getTranslations('category_label'),
            'title' => $this->getTranslations('title'),
            'description' => $this->getTranslations('description'),
            'content' => $this->getTranslations('content'),
            'quote' => $this->getTranslations('quote'),
            'quote_author' => $this->quote_author,
            'quote_author_role' => $this->getTranslations('quote_author_role'),
            'metrics' => $this->getTranslations('metrics'),
            'chapters' => $this->chapters ?? [],
            'blocks' => $this->blocks ?? [],
            'theme_settings' => $this->theme_settings ?? null,
            'tags' => $this->getTranslations('tags'),
            'client_name' => $this->getTranslations('client_name'),
            'project_year' => $this->project_year,
            'live_url' => $this->live_url,
            'github_url' => $this->github_url,
            'featured' => (bool) $this->featured,
            'is_published' => (bool) $this->is_published,
            'sort_order' => $this->sort_order,
            'thumbnail' => $thumbnail ? ['id' => $thumbnail->id, 'url' => $thumbnail->getUrl()] : ($this->fallback_image ? ['id' => null, 'url' => $this->fallback_image] : null),
            'gallery' => $this->getMedia('gallery')->sortBy('order_column')->map(fn ($m) => ['id' => $m->id, 'url' => $m->getUrl(), 'order' => (int) $m->order_column])->values()->all(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ], $completeness);
    }
}
