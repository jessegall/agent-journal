<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Comments\CommentsStore;
use Domain\Comments\Models\Comment;

/**
 * The request of a page about one comment.
 */
final class CommentRequest extends RecordRequest
{
    /**
     * The comment the address names; not found when it does not exist.
     */
    public function record(): Comment
    {
        return $this->makeStore(CommentsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the comment's id.
     */
    protected function routeParameter(): string
    {
        return 'comment';
    }
}
