<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Comments\Models\Comment;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one comment.
 */
#[Scoped]
class CommentRequest extends RecordRequest
{
    /**
     * The comment the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Comment
    {
        return once(fn (): Comment => Comment::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the comment's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'comment';
    }
}
