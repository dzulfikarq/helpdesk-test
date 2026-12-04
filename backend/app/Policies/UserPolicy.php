<?php

namespace App\Policies;

use App\Models\User;

/**
 * User management is restricted to admins. An admin cannot change their own
 * role, which prevents the system from accidentally losing its last admin.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function updateRole(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->id !== $target->id;
    }

    /**
     * Listing staff members (for the "assign to" dropdown) is staff-only.
     */
    public function listStaff(User $user): bool
    {
        return $user->isStaff();
    }
}
