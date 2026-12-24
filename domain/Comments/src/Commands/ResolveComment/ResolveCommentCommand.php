<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\ResolveComment;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;

/**
 * Marks a comment as dealt with.
 *
 * @extends CommentCommand<CommentResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class ResolveCommentCommand extends CommentCommand
{
    public function __construct(
        #[Target(Comment::class)]
        public string $commentId,
    ) {}
}
