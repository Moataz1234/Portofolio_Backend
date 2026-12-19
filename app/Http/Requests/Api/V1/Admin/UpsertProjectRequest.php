<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\ProjectTemplateType;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $projectId = $this->route('project')?->id ?? $this->route('project');

        return [
            'project_category_id' => [
                'required',
                'integer',
                Rule::exists('project_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:140',
                Rule::unique('projects', 'slug')->where('tenant_id', $tenantId)->ignore($projectId),
            ],
            'template_type' => ['sometimes', Rule::enum(ProjectTemplateType::class)],
            'category_label' => ['required', 'array'],
            'category_label.en' => ['required', 'string', 'max:80'],
            'category_label.ar' => ['required', 'string', 'max:80'],
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:160'],
            'title.ar' => ['required', 'string', 'max:160'],
            'description' => ['required', 'array'],
            'description.en' => ['required', 'string', 'max:600'],
            'description.ar' => ['required', 'string', 'max:600'],
            'content' => ['nullable', 'array'],
            'content.en' => ['nullable', 'string'],
            'content.ar' => ['nullable', 'string'],
            'chapters' => ['nullable', 'array', 'max:25'],
            'chapters.*.id' => ['required_with:chapters', 'string', 'max:64'],
            'chapters.*.order' => ['required_with:chapters', 'integer', 'min:0'],
            'chapters.*.title' => ['required_with:chapters', 'array'],
            'chapters.*.title.en' => ['required_with:chapters', 'string', 'max:200'],
            'chapters.*.title.ar' => ['nullable', 'string', 'max:200'],
            'chapters.*.body' => ['required_with:chapters', 'array'],
            'chapters.*.body.en' => ['required_with:chapters', 'string'],
            'chapters.*.body.ar' => ['nullable', 'string'],
            'chapters.*.media' => ['nullable', 'array'],
            'chapters.*.media.*' => ['string', 'max:500'],
            'tags' => ['required', 'array'],
            'tags.en' => ['required', 'array', 'min:1'],
            'tags.en.*' => ['string', 'max:40'],
            'tags.ar' => ['required', 'array', 'min:1'],
            'tags.ar.*' => ['string', 'max:40'],
            'fallback_image' => ['nullable', 'string', 'max:500'],
            'client_name' => ['nullable', 'array'],
            'client_name.en' => ['nullable', 'string', 'max:120'],
            'client_name.ar' => ['nullable', 'string', 'max:120'],
            'project_year' => ['nullable', 'string', 'max:10'],
            'live_url' => ['nullable', 'url', 'max:500'],
            'github_url' => ['nullable', 'url', 'max:500'],
            'featured' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
