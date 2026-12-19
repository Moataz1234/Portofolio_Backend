<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertAboutChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $chapterId = $this->route('about_chapter')?->id ?? $this->route('about_chapter');

        return [
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:64',
                Rule::unique('about_chapters', 'slug')->where('tenant_id', $tenantId)->ignore($chapterId),
            ],
            'code' => ['required', 'array'],
            'code.en' => ['required', 'string', 'max:60'],
            'code.ar' => ['required', 'string', 'max:60'],
            'dock_label' => ['required', 'array'],
            'dock_label.en' => ['required', 'string', 'max:120'],
            'dock_label.ar' => ['required', 'string', 'max:120'],
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:200'],
            'title.ar' => ['required', 'string', 'max:200'],
            'description' => ['required', 'array'],
            'description.en' => ['required', 'string', 'max:1000'],
            'description.ar' => ['required', 'string', 'max:1000'],
            'tags' => ['required', 'array'],
            'tags.en' => ['required', 'array', 'min:1'],
            'tags.ar' => ['required', 'array', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
