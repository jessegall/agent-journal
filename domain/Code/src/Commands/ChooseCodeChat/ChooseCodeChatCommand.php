<?php

declare(strict_types=1);

namespace Domain\Code\Commands\ChooseCodeChat;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Code\Commands\CodeCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Models\Project;

/**
 * Chooses the chat that goes with the editor of a project, for the person who acts.
 *
 * @extends CodeCommand<void>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Use)]
#[Policy(Project::class, Authorize::Use)]
final readonly class ChooseCodeChatCommand extends CodeCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
