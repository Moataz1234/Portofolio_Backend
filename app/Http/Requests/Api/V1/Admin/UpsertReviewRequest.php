<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');
        $req = $isUpdate ? 'sometimes' : 'required';

        return [
            'author_name' => [$req, 'array'],
            'author_name.en' => [$req, 'string', 'max:120'],
            'author_name.ar' => ['nullable', 'string', 'max:120'],

            'author_role' => [$req, 'array'],
            'author_role.en' => [$req, 'string', 'max:160'],
            'author_role.ar' => ['nullable', 'string', 'max:160'],

            'company' => ['nullable', 'string', 'max:160'],

            'tag' => ['nullable', 'array'],
            'tag.en' => ['nullable', 'string', 'max:80'],
            'tag.ar' => ['nullable', 'string', 'max:80'],

            'rating' => [$req, 'integer', 'min:1', 'max:5'],

            'quote' => [$req, 'array'],
            'quote.en' => [$req, 'string', 'max:2000'],
            'quote.ar' => ['nullable', 'string', 'max:2000'],

            'avatar_path' => ['nullable', 'string', 'max:500'],
            // SVG explicitly rejected to prevent stored XSS
            'avatar' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],

            'source' => ['nullable', 'string', Rule::in(['client', 'linkedin', 'clutch', 'upwork', 'google', 'other'])],
            'is_featured' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
