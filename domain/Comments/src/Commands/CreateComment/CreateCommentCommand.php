<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\CreateComment;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Models\Comment;
use PhpOption\Option;

/**
 * Creates a comment with the next comment number.
 */
final readonly class CreateCommentCommand extends CommentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  CreateCommentData  $data
     * @param  Option<string>  $repliesToCommentId  the comment it answers; none for a comment that answers none
     */
    public function __construct(
        public CreateCommentData $data,
        #[Target(Comment::class)]
        public Option $repliesToCommentId,
    ) {}
}
