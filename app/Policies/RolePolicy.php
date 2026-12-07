<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Roles, which are where every permission in this system comes from.
 *
 * Registered for the same reason as UserPolicy: without one, Filament treats
 * `RoleResource` and its delete action as permitted for anyone who clears the
 * resource's `canViewAny()`. That let `roles.manage` strip or delete the
 * `super_admin` role itself and lock the organisation out of its own panel.
 *
 * `super_admin` is deletable by nobody, including a super_admin. There is no
 * case where removing it is the right answer and one where it is catastrophic.
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.manage');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('roles.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.manage');
    }

    /**
     * Editing the super_admin role means editing what the highest boundary in
     * the system is allowed to do. Only something already inside it may.
     */
    public function update(User $user, Role $role): bool
    {
        if (! $user->can('roles.manage')) {
            return false;
        }

        return $role->name !== 'super_admin' || $user->hasRole('super_admin');
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('roles.manage') && $role->name !== 'super_admin';
    }
}
