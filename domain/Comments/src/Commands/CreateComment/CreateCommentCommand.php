<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\CreateComment;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Data\CreateCommentData;
use PhpOption\Option;

/**
 * Creates a comment with the next comment number.
 */
final readonly class CreateCommentCommand extends CommentCommand implements AuthenticatedCommand
{
    /**
     * @param  Option<string>  $repliesToCommentId  the comment it answers; none for a comment that answers none
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateCommentData $data,
        public Option $repliesToCommentId,
    ) {}
}
