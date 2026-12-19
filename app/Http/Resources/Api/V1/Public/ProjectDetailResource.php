<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;

class ProjectDetailResource extends ProjectResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();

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

        return array_merge(parent::toArray($request), [
            'content' => $this->getTranslation('content', $lang, false) ?: null,
            'chapters' => $chapters,
            'gallery' => $this->getMedia('gallery')->map(fn ($m) => $m->getUrl())->values()->all(),
            'clientName' => $this->getTranslation('client_name', $lang, false) ?: null,
            'projectYear' => $this->project_year,
            'liveUrl' => $this->live_url,
            'githubUrl' => $this->github_url,
        ]);
    }
}
