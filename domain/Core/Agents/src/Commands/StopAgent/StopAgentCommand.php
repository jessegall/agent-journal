<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StopAgent;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Sessions\Enums\StoppedWork;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Stops the turn an agent works on, as its Stop button does.
 *
 * @extends AgentCommand<null>
 */
final readonly class StopAgentCommand extends AgentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public StoppedWork $work = StoppedWork::Ended,
    ) {}
}
