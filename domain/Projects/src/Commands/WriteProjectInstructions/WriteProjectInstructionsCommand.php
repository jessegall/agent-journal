<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\WriteProjectInstructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\WriteProjectInstructionsData;
use Domain\Projects\Models\Project;

/**
 * Writes the project's own instruction file in an agent's folder, refused when it changed since it was read or an agent
 * writes in that folder now.
 */
final readonly class WriteProjectInstructionsCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Target(Actor::class)]
        public string $agentId,
        public WriteProjectInstructionsData $data,
    ) {}
}
