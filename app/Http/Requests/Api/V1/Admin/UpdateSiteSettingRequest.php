<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'brand_name' => ['sometimes', 'array'],
            'brand_name.en' => ['required_with:brand_name', 'string', 'max:120'],
            'brand_name.ar' => ['required_with:brand_name', 'string', 'max:120'],
            'brand_short_name' => ['sometimes', 'array'],
            'brand_initials' => ['sometimes', 'string', 'max:5'],
            'brand_tagline' => ['nullable', 'array'],
            'footer_description' => ['nullable', 'array'],
            'availability_label' => ['nullable', 'array'],
            'is_available' => ['sometimes', 'boolean'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'location' => ['nullable', 'array'],
            'footer_cta_label' => ['nullable', 'array'],
            'footer_cta_href' => ['sometimes', 'string', 'max:255'],
            'copyright' => ['nullable', 'array'],
            'section_meta' => ['nullable', 'array'],
        ];
    }
}
