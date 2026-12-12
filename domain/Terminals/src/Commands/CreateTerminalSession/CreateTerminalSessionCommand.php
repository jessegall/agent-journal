<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalSession;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\TerminalCommand;

/**
 * Creates the agent of a terminal on the user's machine, on the user's local account for its program, working in a
 * project, and the driver run it reports to. The local account is made with the given id when the user has none yet.
 */
final readonly class CreateTerminalSessionCommand extends TerminalCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Project::class)]
        public string $projectId,
        public CreateAgentData $data,
        public string $tokenHash,
        public AccountProvider $provider,
        public string $localAccountId,
    ) {}
}
