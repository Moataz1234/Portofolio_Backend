<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'value' => ['required', 'integer', 'min:0'],
            'suffix' => ['nullable', 'string', 'max:16'],
            'pad_zero' => ['sometimes', 'boolean'],
            'accent_value' => ['sometimes', 'boolean'],
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:120'],
            'title.ar' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'array'],
            'tags' => ['nullable', 'array'],
            'badge' => ['nullable', 'array'],
            'footnote' => ['nullable', 'array'],
            'cta_href' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'array'],
        ];
    }
}
