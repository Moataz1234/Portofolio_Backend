<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function before(User $user): ?bool
    {
        if ($user->role === UserRole::SUPER_ADMIN) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::OWNER, UserRole::EDITOR], true);
    }

    public function view(User $user, Review $review): bool
    {
        return $this->viewAny($user) && (int) $review->tenant_id === (int) $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Review $review): bool
    {
        return $this->view($user, $review);
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->view($user, $review);
    }
}
