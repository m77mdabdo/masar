<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Staff accounts.
 *
 * Before this policy existed `UserResource` declared only `canViewAny()`, and
 * Filament allows anything it has no policy for: a missing policy returns
 * allow, and so does a policy that exists but lacks the method — it never
 * reaches Laravel's Gate, which would have denied. So `users.manage` was
 * unbounded once you were inside the resource. An editor-in-chief, who holds
 * `users.manage` but is deliberately denied `roles.manage`, could open any
 * account and grant it `super_admin`; could change the super admin's email to
 * an address they control and take the account over through the panel's own
 * password-reset flow; and could delete the super admin, or themselves.
 *
 * `super_admin` is a boundary this codebase draws on purpose — it is the only
 * role that reaches Horizon (HorizonServiceProvider) and the only one that can
 * edit roles. A rule that lets the role below it hand itself the role above it
 * is not a boundary.
 *
 * The role *set* submitted with the form is guarded in `UserResource`, not
 * here: a policy sees the record, never the payload.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function view(User $user, User $subject): bool
    {
        return $user->can('users.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    /**
     * Editing an account includes its email, and the panel can send a password
     * reset to whatever address is there. So editing a super_admin is editing
     * the account that reaches everything: only a super_admin may.
     */
    public function update(User $user, User $subject): bool
    {
        if (! $user->can('users.manage')) {
            return false;
        }

        return ! $subject->hasRole('super_admin') || $user->hasRole('super_admin');
    }

    /**
     * Never yourself: an administrator who deletes their own account cannot
     * undo it from the panel. Never the last super_admin either, which would
     * leave the organisation locked out of its own newsroom with no way back
     * except `masar:owner` on the server.
     */
    public function delete(User $user, User $subject): bool
    {
        if (! $user->can('users.manage') || $user->is($subject)) {
            return false;
        }

        if (! $subject->hasRole('super_admin')) {
            return true;
        }

        return $user->hasRole('super_admin')
            && User::role('super_admin')->count() > 1;
    }
}
