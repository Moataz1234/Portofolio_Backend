<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHeroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'typewriter_prefix' => ['sometimes', 'array'],
            'typewriter_words' => ['sometimes', 'array'],
            'primary_cta_label' => ['sometimes', 'array'],
            'primary_cta_href' => ['sometimes', 'string', 'max:255'],
            'secondary_cta_label' => ['sometimes', 'array'],
            'secondary_cta_href' => ['sometimes', 'string', 'max:255'],
            'intro_top_prefix' => ['sometimes', 'array'],
            'intro_top_highlight' => ['sometimes', 'array'],
            'intro_main_word' => ['sometimes', 'array'],
            'intro_bottom_accent' => ['sometimes', 'array'],
            'intro_vertical_list' => ['sometimes', 'array'],
        ];
    }
}
