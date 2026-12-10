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
    protected const string PARAMETER = 'comment';

    /**
     * The comment the address names; not found when it does not exist.
     */
    public function comment(): Comment
    {
        return $this->store(CommentsStore::class)->findOrFail($this->recordId());
    }
}
