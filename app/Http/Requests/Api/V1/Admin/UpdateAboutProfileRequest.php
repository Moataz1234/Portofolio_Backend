<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAboutProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'badge' => ['nullable', 'array'],
            'badge.en' => ['nullable', 'string', 'max:160'],
            'badge.ar' => ['nullable', 'string', 'max:160'],

            'heading' => ['nullable', 'array'],
            'heading.en' => ['nullable', 'string', 'max:255'],
            'heading.ar' => ['nullable', 'string', 'max:255'],

            'bio' => ['nullable', 'array'],
            'bio.en' => ['nullable', 'string', 'max:2500'],
            'bio.ar' => ['nullable', 'string', 'max:2500'],

            'primary_cta' => ['nullable', 'array'],
            'primary_cta.label' => ['nullable', 'array'],
            'primary_cta.label.en' => ['nullable', 'string', 'max:120'],
            'primary_cta.label.ar' => ['nullable', 'string', 'max:120'],
            'primary_cta.href' => ['nullable', 'string', 'max:255'],

            'secondary_cta' => ['nullable', 'array'],
            'secondary_cta.label' => ['nullable', 'array'],
            'secondary_cta.label.en' => ['nullable', 'string', 'max:120'],
            'secondary_cta.label.ar' => ['nullable', 'string', 'max:120'],
            'secondary_cta.href' => ['nullable', 'string', 'max:255'],

            'trust_strip' => ['nullable', 'array'],
            'trust_strip.label' => ['nullable', 'array'],
            'trust_strip.label.en' => ['nullable', 'string', 'max:200'],
            'trust_strip.label.ar' => ['nullable', 'string', 'max:200'],
            'trust_strip.note' => ['nullable', 'array'],
            'trust_strip.note.en' => ['nullable', 'string', 'max:255'],
            'trust_strip.note.ar' => ['nullable', 'string', 'max:255'],
            'trust_strip.clients' => ['nullable', 'array', 'max:20'],
            'trust_strip.clients.*.name' => ['required_with:trust_strip.clients', 'string', 'max:120'],
            'trust_strip.clients.*.icon' => ['nullable', 'string', 'max:60'],
            'trust_strip.clients.*.logoUrl' => ['nullable', 'string', 'max:500'],

            'stats' => ['nullable', 'array', 'max:12'],
            'stats.*.id' => ['nullable', 'string', 'max:60'],
            'stats.*.value' => ['required_with:stats', 'string', 'max:40'],
            'stats.*.label' => ['required_with:stats', 'array'],
            'stats.*.label.en' => ['required_with:stats', 'string', 'max:120'],
            'stats.*.label.ar' => ['nullable', 'string', 'max:120'],
            'stats.*.visual' => ['nullable', 'string', 'max:40'],
            'stats.*.meta' => ['nullable', 'array'],
            'stats.*.meta.en' => ['nullable', 'string', 'max:80'],
            'stats.*.meta.ar' => ['nullable', 'string', 'max:80'],

            'experience_title' => ['nullable', 'array'],
            'experience_title.en' => ['nullable', 'string', 'max:160'],
            'experience_title.ar' => ['nullable', 'string', 'max:160'],

            'experience' => ['nullable', 'array', 'max:30'],
            'experience.*.id' => ['nullable', 'string', 'max:80'],
            'experience.*.role' => ['required_with:experience', 'array'],
            'experience.*.role.en' => ['required_with:experience', 'string', 'max:160'],
            'experience.*.role.ar' => ['nullable', 'string', 'max:160'],
            'experience.*.company' => ['nullable', 'array'],
            'experience.*.company.en' => ['nullable', 'string', 'max:160'],
            'experience.*.company.ar' => ['nullable', 'string', 'max:160'],
            'experience.*.period' => ['required_with:experience', 'array'],
            'experience.*.period.en' => ['required_with:experience', 'string', 'max:80'],
            'experience.*.period.ar' => ['nullable', 'string', 'max:80'],
            'experience.*.summary' => ['nullable', 'array'],
            'experience.*.summary.en' => ['nullable', 'string', 'max:1500'],
            'experience.*.summary.ar' => ['nullable', 'string', 'max:1500'],

            'skills_title' => ['nullable', 'array'],
            'skills_title.en' => ['nullable', 'string', 'max:160'],
            'skills_title.ar' => ['nullable', 'string', 'max:160'],

            'skills' => ['nullable', 'array', 'max:30'],
            'skills.*.id' => ['nullable', 'string', 'max:80'],
            'skills.*.category' => ['required_with:skills', 'array'],
            'skills.*.category.en' => ['required_with:skills', 'string', 'max:120'],
            'skills.*.category.ar' => ['nullable', 'string', 'max:120'],
            'skills.*.items' => ['required_with:skills', 'array'],
            'skills.*.items.en' => ['required_with:skills', 'string', 'max:500'],
            'skills.*.items.ar' => ['nullable', 'string', 'max:500'],
            'skills.*.level' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }
}
