<?php

declare(strict_types=1);

namespace Domain\Agents\Commands\CreateAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Agents\Commands\AgentCommand;
use Domain\Agents\Data\CreateAgentData;
use PhpOption\Option;

/**
 * Makes an existing actor an agent, with a name and the next agent number.
 */
final readonly class CreateAgentCommand extends AgentCommand
{
    /**
     * @param  Option<string>  $accountId  the account the agent runs on; none for the driver's own login
     * @param  Option<string>  $projectId  the project the agent works in; none for an agent without one
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Actor::class)]
        public string $participantId,
        public CreateAgentData $data,
        public Option $accountId,
        public Option $projectId,
    ) {}
}
