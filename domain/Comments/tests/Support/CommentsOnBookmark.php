<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Tests\Fixtures\DockCards\BookmarkResource;
use Tests\Support\SeedsBookmarks;

/**
 * Bookmarks of an agent or of a user, with comments on them.
 */
trait CommentsOnBookmark
{
    use SeedsBookmarks;
    use SeedsComments;

    /**
     * A bookmark that belongs to the actor, as its reference.
     */
    private function bookmarkOf(Actor $owner): string
    {
        $bookmark = $this->asActor($owner, fn (): BookmarkResource => $this->bookmark());

        return "bookmark:{$bookmark->id}";
    }
}
