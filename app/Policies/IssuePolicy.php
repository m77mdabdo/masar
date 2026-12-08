<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Issue;
use App\Models\User;

/**
 * Composing an issue is the same act as composing the front page: deciding
 * which stories a reader meets first, and in what order.
 *
 * So it is gated on `homepage.manage` rather than on a permission of its own.
 * The alternative — `issue.manage` — would be a second name for one capability
 * held by the same three roles, and a permission nothing distinguishes is a
 * checkbox that teaches an editor nothing.
 *
 * It is deliberately NOT `article.update.any` (the TaxonomyPolicy rule): an SEO
 * specialist may edit any article and has no business deciding what the
 * magazine leads with.
 */
class IssuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('homepage.manage');
    }

    public function view(User $user, Issue $issue): bool
    {
        return $user->can('homepage.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('homepage.manage');
    }

    public function update(User $user, Issue $issue): bool
    {
        return $user->can('homepage.manage');
    }

    /**
     * A published issue is a page readers have seen and linked to. Unpublish it
     * first: the deletion then removes something nothing points at.
     */
    public function delete(User $user, Issue $issue): bool
    {
        return $user->can('homepage.manage') && ! $issue->is_published;
    }
}
