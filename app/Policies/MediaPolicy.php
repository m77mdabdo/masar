<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/**
 * The media library.
 *
 * `media.manage` was a permission held by four roles and checked nowhere,
 * because there was no library surface for it to gate: the role editor offered
 * a checkbox that granted no capability. It was removed rather than left as a
 * promise, and docs/DEFERRED.md said it would come back with something behind
 * it. This is that something.
 */
class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('media.manage');
    }

    public function view(User $user, Media $media): bool
    {
        return $user->can('media.manage');
    }

    /**
     * Nothing is created here. An image arrives attached to the thing it
     * illustrates — an article, an issue, a company — and a media row with no
     * owner is a file nothing renders.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Credit, alt text, caption, source, focal point. Not the file: replacing
     * the bytes under a record would change every rendition and every page
     * using it, which is an upload on the owning record, not an edit here.
     */
    public function update(User $user, Media $media): bool
    {
        return $user->can('media.manage');
    }

    /**
     * Retiring an image is removing it from whatever it illustrates, so it is
     * refused while that thing is published: the page would render a hole, and
     * nothing else in the panel would say why.
     *
     * The owner is checked through the media record's own morph, so this holds
     * for an article's hero, an issue's cover and anything mapped later.
     */
    public function delete(User $user, Media $media): bool
    {
        if (! $user->can('media.manage')) {
            return false;
        }

        return ! $media->belongsToPublishedContent();
    }
}
