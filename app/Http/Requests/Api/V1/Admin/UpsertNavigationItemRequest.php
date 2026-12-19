<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\NavigationLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertNavigationItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'location' => ['required', Rule::enum(NavigationLocation::class)],
            'label' => ['required', 'array'],
            'label.en' => ['required', 'string', 'max:80'],
            'label.ar' => ['required', 'string', 'max:80'],
            'href' => ['required', 'string', 'max:255'],
            'is_external' => ['sometimes', 'boolean'],
            'is_enabled' => ['sometimes', 'boolean'],
            'group_key' => ['nullable', 'string', 'alpha_dash', 'max:64'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
