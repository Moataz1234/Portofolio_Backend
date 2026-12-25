<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\ServiceIcon;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $serviceId = $this->route('service')?->id ?? $this->route('service');

        return [
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:120',
                Rule::unique('services', 'slug')->where('tenant_id', $tenantId)->ignore($serviceId),
            ],
            'number' => ['required', 'string', 'max:8'],
            'icon' => ['required', Rule::enum(ServiceIcon::class)],
            'category_slug' => ['nullable', 'string', 'alpha_dash', 'max:80'],
            'category' => ['nullable', 'array'],
            'category.en' => ['nullable', 'string', 'max:80'],
            'category.ar' => ['nullable', 'string', 'max:80'],
            'badge' => ['nullable', 'array'],
            'badge.en' => ['nullable', 'string', 'max:80'],
            'badge.ar' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:160'],
            'title.ar' => ['required', 'string', 'max:160'],
            'description' => ['required', 'array'],
            'description.en' => ['required', 'string', 'max:600'],
            'description.ar' => ['required', 'string', 'max:600'],
            'tags' => ['nullable', 'array'],
            'tags.en' => ['nullable', 'array', 'max:12'],
            'tags.en.*' => ['string', 'max:40'],
            'tags.ar' => ['nullable', 'array', 'max:12'],
            'tags.ar.*' => ['string', 'max:40'],
            'deliverables' => ['required', 'array'],
            'deliverables.en' => ['required', 'array', 'min:1'],
            'deliverables.en.*' => ['string', 'max:80'],
            'deliverables.ar' => ['required', 'array', 'min:1'],
            'deliverables.ar.*' => ['string', 'max:80'],
            'timeline' => ['nullable', 'array'],
            'timeline.en' => ['nullable', 'string', 'max:80'],
            'timeline.ar' => ['nullable', 'string', 'max:80'],
            'href' => ['sometimes', 'string', 'max:255'],
            'featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
