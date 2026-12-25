<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\GiveProjectToChat;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Gives the project to the chat for the user who acts.
 *
 * @extends ProjectCommand<ProjectResource>
 */
#[InternalCommand]
final readonly class GiveProjectToChatCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $inboxId,
    ) {}
}
