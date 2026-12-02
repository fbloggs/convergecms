<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

class ContactMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ContactMessage $message): bool
    {
        return true;
    }

    /** Messages only come from the website form. */
    public function create(User $user): bool
    {
        return false;
    }

    /** Lets editors mark messages read/unread; content can't be edited (there is no edit form). */
    public function update(User $user, ContactMessage $message): bool
    {
        return true;
    }

    public function delete(User $user, ContactMessage $message): bool
    {
        return $user->isSiteAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSiteAdmin();
    }
}
