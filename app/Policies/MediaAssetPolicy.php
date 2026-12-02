<?php

namespace App\Policies;

use App\Models\MediaAsset;
use App\Models\User;

/**
 * Site Admins and Content Editors manage the library; only Site Admins delete,
 * since removing a file breaks any live page that uses it (same rule as Pages).
 */
class MediaAssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSiteAdmin() || $user->isContentEditor();
    }

    public function view(User $user, MediaAsset $asset): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, MediaAsset $asset): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, MediaAsset $asset): bool
    {
        return $user->isSiteAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSiteAdmin();
    }
}
