<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\CreateComment;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Data\CreateCommentData;

/**
 * Creates a comment with the next comment number.
 */
final readonly class CreateCommentCommand extends CommentCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public CreateCommentData $data,
    ) {}
}
