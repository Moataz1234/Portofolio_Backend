<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        $memberId = $this->route('team')?->id ?? $this->route('team');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($memberId)],
            'password' => [$memberId ? 'nullable' : 'required', 'string', 'min:8'],
            // Owners can only assign editor role (never escalate to super_admin)
            'role' => ['sometimes', Rule::in([UserRole::EDITOR->value])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
