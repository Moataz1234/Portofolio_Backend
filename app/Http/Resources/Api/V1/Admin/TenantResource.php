<?php

namespace App\Http\Resources\Api\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'customDomain' => $this->custom_domain,
            'status' => $this->status?->value ?? (string) $this->status,
            'plan' => $this->plan,
            'settings' => $this->settings,
            'usersCount' => $this->whenCounted('users'),
            'projectsCount' => $this->whenCounted('projects'),
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
