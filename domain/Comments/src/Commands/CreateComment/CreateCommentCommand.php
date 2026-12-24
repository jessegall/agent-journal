<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\CreateComment;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;

/**
 * Creates a comment with the next comment number.
 *
 * @extends CommentCommand<CommentResource>
 */
#[Policy(Comment::class, Authorize::Create)]
#[PageCommand(outcome: PageOutcome::NewRecord)]
final readonly class CreateCommentCommand extends CommentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  CreateCommentData  $data
     * @param  Option<string>  $parentCommentId  the comment it answers; none for a comment that answers none
     */
    public function __construct(
        public CreateCommentData $data,
        #[Target(Comment::class)]
        public Option $parentCommentId = new None(),
    ) {}
}
