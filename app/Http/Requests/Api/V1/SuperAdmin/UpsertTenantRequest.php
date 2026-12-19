<?php

namespace App\Http\Requests\Api\V1\SuperAdmin;

use App\Enums\TenantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        $tenantId = $this->route('tenant')?->id ?? $this->route('tenant');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'alpha_dash', 'max:64', Rule::unique('tenants', 'slug')->ignore($tenantId)],
            'custom_domain' => ['nullable', 'string', 'max:255', Rule::unique('tenants', 'custom_domain')->ignore($tenantId)],
            'status' => ['sometimes', Rule::enum(TenantStatus::class)],
            'plan' => ['sometimes', 'string', 'max:32'],
            'settings' => ['nullable', 'array'],
            'owner' => ['nullable', 'array'],
            'owner.name' => ['required_with:owner', 'string', 'max:120'],
            'owner.email' => ['required_with:owner', 'email', 'unique:users,email'],
            'owner.password' => ['required_with:owner', 'string', 'min:8'],
        ];
    }
}
