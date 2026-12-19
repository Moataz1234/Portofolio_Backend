<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertServiceFormRequest extends FormRequest
{
    public const ALLOWED_FIELD_TYPES = [
        'text',
        'textarea',
        'email',
        'phone',
        'select',
        'radio',
        'checkbox',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:160'],
            'title.ar' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'array'],
            'subtitle.en' => ['nullable', 'string', 'max:400'],
            'subtitle.ar' => ['nullable', 'string', 'max:400'],
            'is_active' => ['sometimes', 'boolean'],

            'steps' => ['required', 'array', 'min:1', 'max:10'],
            'steps.*.id' => ['required', 'string', 'max:64'],
            'steps.*.order' => ['required', 'integer', 'min:1'],
            'steps.*.title' => ['required', 'array'],
            'steps.*.title.en' => ['required', 'string', 'max:160'],
            'steps.*.title.ar' => ['nullable', 'string', 'max:160'],
            'steps.*.description' => ['nullable', 'array'],
            'steps.*.description.en' => ['nullable', 'string', 'max:400'],
            'steps.*.description.ar' => ['nullable', 'string', 'max:400'],
            'steps.*.fields' => ['required', 'array', 'min:1', 'max:20'],
            'steps.*.fields.*.id' => ['required', 'string', 'max:64'],
            'steps.*.fields.*.key' => ['required', 'string', 'alpha_dash', 'max:64'],
            // Strictly non-file field types — voice notes are handled separately via audio_rules
            'steps.*.fields.*.type' => ['required', 'string', Rule::in(self::ALLOWED_FIELD_TYPES)],
            'steps.*.fields.*.required' => ['sometimes', 'boolean'],
            'steps.*.fields.*.label' => ['required', 'array'],
            'steps.*.fields.*.label.en' => ['required', 'string', 'max:160'],
            'steps.*.fields.*.label.ar' => ['nullable', 'string', 'max:160'],
            'steps.*.fields.*.placeholder' => ['nullable', 'array'],
            'steps.*.fields.*.options' => ['nullable', 'array'],

            'theme' => ['nullable', 'array'],
            'theme.primaryColor' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'theme.surfaceColor' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'theme.accentColor' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'theme.buttonRadius' => ['nullable', 'string', 'max:20'],

            'audio_rules' => ['nullable', 'array'],
            'audio_rules.allow_voice_note' => ['sometimes', 'boolean'],
            'audio_rules.max_audio_seconds' => ['sometimes', 'integer', 'min:5', 'max:600'],
            'audio_rules.max_file_mb' => ['sometimes', 'integer', 'min:1', 'max:25'],
        ];
    }
}
