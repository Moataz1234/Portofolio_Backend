<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\NewsVisualType;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertNewsPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $newsId = $this->route('news')?->id ?? $this->route('news');

        return [
            'news_category_id' => [
                'required',
                'integer',
                Rule::exists('news_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:160',
                Rule::unique('news_posts', 'slug')->where('tenant_id', $tenantId)->ignore($newsId),
            ],
            'issue' => ['required', 'string', 'max:16'],
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:200'],
            'title.ar' => ['required', 'string', 'max:200'],
            'excerpt' => ['required', 'array'],
            'excerpt.en' => ['required', 'string', 'max:600'],
            'excerpt.ar' => ['required', 'string', 'max:600'],
            'highlights' => ['nullable', 'array'],
            'highlights.en' => ['nullable', 'array'],
            'highlights.ar' => ['nullable', 'array'],
            'body' => ['required', 'array'],
            'body.en' => ['required', 'array', 'min:1'],
            'body.ar' => ['required', 'array', 'min:1'],
            'tags' => ['required', 'array'],
            'tags.en' => ['required', 'array', 'min:1'],
            'tags.ar' => ['required', 'array', 'min:1'],
            'visual_type' => ['required', Rule::enum(NewsVisualType::class)],
            'visual_code' => ['nullable', 'string', 'max:32'],
            'read_time_minutes' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'external_href' => ['nullable', 'string', 'max:500'],
            'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
