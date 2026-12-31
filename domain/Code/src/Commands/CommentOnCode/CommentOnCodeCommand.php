<?php

declare(strict_types=1);

namespace Domain\Code\Commands\CommentOnCode;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Code\Commands\CodeCommand;
use Domain\Code\Data\CodeCommentData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Models\Project;

/**
 * Sends a comment on lines of a file into the chat of the editor, as a message of the person who acts.
 *
 * @extends CodeCommand<void>
 */
#[Atomic]
#[PageCommand]
#[Policy(Inbox::class, Authorize::Use)]
#[Policy(Project::class, Authorize::Use)]
final readonly class CommentOnCodeCommand extends CodeCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public CodeCommentData $data,
    ) {}
}
