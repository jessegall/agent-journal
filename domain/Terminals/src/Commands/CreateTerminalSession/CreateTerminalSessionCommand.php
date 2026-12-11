<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalSession;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Agents\Data\CreateAgentData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\TerminalCommand;

/**
 * Creates the agent of a terminal on the user's machine, working in a project, and the driver run it reports to.
 */
final readonly class CreateTerminalSessionCommand extends TerminalCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Project::class)]
        public string $projectId,
        public CreateAgentData $data,
        public string $tokenHash,
    ) {}
}
