<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Resources\CommentResource;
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
     * A new comment of the signed-in actor on a bookmark of that actor.
     */
    private function comment(): CommentResource
    {
        $record = $this->bookmarkOf($this->actor());

        return $this->dispatch(new CreateCommentCommand(CreateCommentData::new('This needs a test.', $record)));
    }

    /**
     * A bookmark that belongs to the actor, as its reference.
     */
    private function bookmarkOf(Actor $owner): string
    {
        $bookmark = $this->asActor($owner, fn (): BookmarkResource => $this->bookmark());

        return "bookmark:{$bookmark->id}";
    }
}
