<?php

namespace App\Http\Requests\Api\V1\Public;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:200'],
            'serviceSlug' => [
                'nullable',
                'string',
                'max:120',
                Rule::exists('services', 'slug')->where('tenant_id', $tenantId),
            ],
            'budget' => ['nullable', 'string', 'max:80'],
            'timeline' => ['nullable', 'string', 'max:80'],
            'language' => ['nullable', 'string', Rule::in(config('tenancy.locales', ['en', 'ar']))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,webp', 'max:10240'],
            'website' => ['nullable', 'max:0'], // honeypot
        ];
    }
}
