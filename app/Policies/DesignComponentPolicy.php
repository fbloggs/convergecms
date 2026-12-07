<?php

namespace App\Policies;

use App\Models\DesignComponent;
use App\Models\User;

/** Site Admins build components; everyone can use them in the page builder. */
class DesignComponentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSiteAdmin();
    }

    public function view(User $user, DesignComponent $component): bool
    {
        return $user->isSiteAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSiteAdmin();
    }

    public function update(User $user, DesignComponent $component): bool
    {
        return $user->isSiteAdmin();
    }

    public function delete(User $user, DesignComponent $component): bool
    {
        return $user->isSiteAdmin();
    }

    public function replicate(User $user, DesignComponent $component): bool
    {
        return $user->isSiteAdmin();
    }
}
