<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\ReadComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Models\Comment;

/**
 * Records when an agent read a comment for the first time.
 *
 * @extends CommentCommand<null>
 */
final readonly class ReadCommentCommand extends CommentCommand
{
    public function __construct(
        #[Target(Comment::class)]
        public string $commentId,
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
