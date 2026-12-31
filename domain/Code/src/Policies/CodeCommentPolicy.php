<?php

declare(strict_types=1);

namespace Domain\Code\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Code\Models\CodeComment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * A comment on lines is for who may see the chat it went to.
 */
final readonly class CodeCommentPolicy
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Whether the actor may answer, resolve and put back the comment.
     */
    public function use(Actor $actor, CodeComment $comment): bool
    {
        $filters = InboxFilters::visibleTo($actor)->only($comment->inbox_id);

        return $this->inboxes->findMany($filters)->isNotEmpty();
    }
}
