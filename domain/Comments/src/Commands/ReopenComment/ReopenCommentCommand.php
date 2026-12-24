<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\ReopenComment;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;

/**
 * Puts a comment that was marked as dealt with beside the text again.
 *
 * @extends CommentCommand<CommentResource>
 */
#[PageCommand]
#[Policy(Comment::class, Authorize::Update)]
final readonly class ReopenCommentCommand extends CommentCommand
{
    public function __construct(
        #[Target(Comment::class)]
        public string $commentId,
    ) {}
}
