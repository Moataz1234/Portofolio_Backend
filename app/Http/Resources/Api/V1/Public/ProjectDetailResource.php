<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;

class ProjectDetailResource extends ProjectResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();

        $mediaById = $this->getMedia('gallery')
            ->concat($this->getMedia('thumbnail'))
            ->keyBy('id')
            ->map(fn ($m) => [
                'id' => $m->id,
                'url' => $m->getUrl(),
                'name' => $m->name,
                'mime' => $m->mime_type,
            ]);

        $chapters = collect($this->chapters ?? [])
            ->sortBy('order')
            ->values()
            ->map(function (array $chapter) use ($lang): array {
                return [
                    'id' => $chapter['id'] ?? null,
                    'order' => (int) ($chapter['order'] ?? 0),
                    'title' => is_array($chapter['title'] ?? null)
                        ? ($chapter['title'][$lang] ?? $chapter['title']['en'] ?? '')
                        : (string) ($chapter['title'] ?? ''),
                    'body' => is_array($chapter['body'] ?? null)
                        ? ($chapter['body'][$lang] ?? $chapter['body']['en'] ?? '')
                        : (string) ($chapter['body'] ?? ''),
                    'media' => $chapter['media'] ?? [],
                ];
            })
            ->all();

        $blocks = collect($this->blocks ?? [])
            ->sortBy('order')
            ->values()
            ->map(function (array $block) use ($lang, $mediaById): array {
                $rawContent = $block['content'] ?? [];
                $localizedContent = is_array($rawContent) && (isset($rawContent['en']) || isset($rawContent['ar']))
                    ? ($rawContent[$lang] ?? $rawContent['en'] ?? [])
                    : $rawContent;

                $mediaIds = is_array($block['mediaIds'] ?? null) ? $block['mediaIds'] : [];
                $resolvedMedia = collect($mediaIds)
                    ->map(fn ($id) => $mediaById->get((int) $id))
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'id' => $block['id'] ?? null,
                    'type' => $block['type'] ?? 'heading_text',
                    'order' => (int) ($block['order'] ?? 0),
                    'layout' => $block['layout'] ?? [],
                    'content' => $localizedContent,
                    'embedUrl' => $block['embedUrl'] ?? null,
                    'mediaIds' => array_values(array_map('intval', $mediaIds)),
                    'media' => $resolvedMedia,
                ];
            })
            ->all();

        return array_merge(parent::toArray($request), [
            'content' => $this->getTranslation('content', $lang, false) ?: null,
            'chapters' => $chapters,
            'blocks' => $blocks,
            'themeSettings' => $this->theme_settings ?? null,
            'gallery' => $this->getMedia('gallery')->map(fn ($m) => $m->getUrl())->values()->all(),
            'clientName' => $this->getTranslation('client_name', $lang, false) ?: null,
            'projectYear' => $this->project_year,
            'liveUrl' => $this->live_url,
            'githubUrl' => $this->github_url,
        ]);
    }
}
