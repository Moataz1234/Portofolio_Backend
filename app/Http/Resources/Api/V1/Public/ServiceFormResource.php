<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceFormResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();
        $audioRules = $this->resolvedAudioRules();

        $steps = collect($this->steps ?? [])
            ->sortBy('order')
            ->values()
            ->map(function (array $step) use ($lang): array {
                $fields = collect($step['fields'] ?? [])->map(function (array $field) use ($lang): array {
                    $options = collect($field['options'] ?? [])->map(fn (array $opt) => [
                        'value' => $opt['value'] ?? '',
                        'label' => is_array($opt['label'] ?? null)
                            ? ($opt['label'][$lang] ?? $opt['label']['en'] ?? '')
                            : (string) ($opt['label'] ?? ''),
                    ])->values()->all();

                    return [
                        'id' => $field['id'] ?? '',
                        'key' => $field['key'] ?? '',
                        'type' => $field['type'] ?? 'text',
                        'required' => (bool) ($field['required'] ?? false),
                        'label' => is_array($field['label'] ?? null)
                            ? ($field['label'][$lang] ?? $field['label']['en'] ?? '')
                            : (string) ($field['label'] ?? ''),
                        'placeholder' => is_array($field['placeholder'] ?? null)
                            ? ($field['placeholder'][$lang] ?? $field['placeholder']['en'] ?? '')
                            : (string) ($field['placeholder'] ?? ''),
                        'options' => $options,
                    ];
                })->values()->all();

                return [
                    'id' => $step['id'] ?? '',
                    'order' => (int) ($step['order'] ?? 1),
                    'title' => is_array($step['title'] ?? null)
                        ? ($step['title'][$lang] ?? $step['title']['en'] ?? '')
                        : (string) ($step['title'] ?? ''),
                    'description' => is_array($step['description'] ?? null)
                        ? ($step['description'][$lang] ?? $step['description']['en'] ?? '')
                        : (string) ($step['description'] ?? ''),
                    'fields' => $fields,
                ];
            })
            ->all();

        return [
            'id' => $this->id,
            'serviceSlug' => $this->service?->slug,
            'serviceTitle' => $this->service?->getTranslation('title', $lang),
            'title' => $this->getTranslation('title', $lang),
            'subtitle' => $this->getTranslation('subtitle', $lang, false) ?: null,
            'steps' => $steps,
            'theme' => $this->resolvedTheme(),
            'audioRules' => [
                'allowVoiceNote' => $audioRules['allow_voice_note'],
                'maxAudioSeconds' => $audioRules['max_audio_seconds'],
                'maxFileMb' => $audioRules['max_file_mb'],
                'allowedMimes' => ['audio/webm', 'audio/ogg', 'audio/mp4', 'audio/mpeg', 'audio/wav'],
            ],
        ];
    }
}
