<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\SocialPlatform;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertSocialLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $socialId = $this->route('social')?->id ?? $this->route('social');

        return [
            'platform' => [
                'required',
                Rule::enum(SocialPlatform::class),
                Rule::unique('social_links', 'platform')->where('tenant_id', $tenantId)->ignore($socialId),
            ],
            'label' => ['required', 'array'],
            'label.en' => ['required', 'string', 'max:120'],
            'label.ar' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:500'],
            'show_in_hero' => ['sometimes', 'boolean'],
            'show_in_footer' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
