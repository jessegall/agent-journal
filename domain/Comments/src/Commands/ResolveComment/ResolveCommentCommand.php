<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\ResolveComment;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;

/**
 * Marks a comment as dealt with.
 *
 * @extends CommentCommand<CommentResource>
 */
#[PageCommand]
#[Policy(Comment::class, Authorize::Update)]
final readonly class ResolveCommentCommand extends CommentCommand
{
    public function __construct(
        #[Target(Comment::class)]
        public string $commentId,
    ) {}
}
