<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\DeleteComment;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\DeletesWork;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Models\Comment;

/**
 * Deletes a comment.
 *
 * @extends CommentCommand<null>
 */
#[DeletesWork(Comment::class)]
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Comment::class, Authorize::Delete)]
final readonly class DeleteCommentCommand extends CommentCommand
{
    public function __construct(
        #[Target(Comment::class)]
        public string $commentId,
    ) {}
}
