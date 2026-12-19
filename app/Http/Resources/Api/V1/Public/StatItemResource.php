<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();

        $data = [
            'id' => $this->slot_key,
            'value' => $this->value,
            'suffix' => $this->suffix ?? '',
            'padZero' => (bool) $this->pad_zero,
            'accentValue' => (bool) $this->accent_value,
            'title' => $this->getTranslation('title', $lang),
        ];

        $subtitle = $this->getTranslation('subtitle', $lang, false);
        if ($subtitle !== '' && $subtitle !== null) {
            $data['subtitle'] = $subtitle;
        }

        $tags = $this->getTranslation('tags', $lang, false);
        if (is_array($tags) && count($tags) > 0) {
            $data['tags'] = $tags;
        }

        $badge = $this->getTranslation('badge', $lang, false);
        if ($badge !== '' && $badge !== null) {
            $data['badge'] = $badge;
        }

        $footnote = $this->getTranslation('footnote', $lang, false);
        if ($footnote !== '' && $footnote !== null) {
            $data['footnote'] = $footnote;
        }

        if ($this->cta_href) {
            $data['ctaHref'] = $this->cta_href;
        }

        $ctaLabel = $this->getTranslation('cta_label', $lang, false);
        if ($ctaLabel !== '' && $ctaLabel !== null) {
            $data['ctaLabel'] = $ctaLabel;
        }

        return $data;
    }
}
