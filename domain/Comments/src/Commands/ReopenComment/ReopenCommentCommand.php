<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\ReopenComment;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;

/**
 * Puts a comment that was marked as dealt with beside the text again.
 *
 * @extends CommentCommand<CommentResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class ReopenCommentCommand extends CommentCommand
{
    public function __construct(
        #[Target(Comment::class)]
        public string $commentId,
    ) {}
}
