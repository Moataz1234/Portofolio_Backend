<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertStatItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $statId = $this->route('stat')?->id ?? $this->route('statItem')?->id ?? $this->route('stat');

        return [
            'slot_key' => [
                $statId ? 'sometimes' : 'required',
                'string',
                'alpha_dash',
                'max:32',
                Rule::unique('stat_items', 'slot_key')->where('tenant_id', $tenantId)->ignore($statId),
            ],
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
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
