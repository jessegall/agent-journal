<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\LimitAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\AgentServiceLimit;
use Domain\Integrations\Support\AgentServiceLimitReader;
use Domain\Integrations\Support\ManagedAgentReader;

#[Handles(LimitAgentCommand::class)]
final readonly class LimitAgentHandler extends CommandHandler
{
    public function __construct(private ManagedAgentReader $agents, private AgentServiceLimitReader $limits) {}

    /**
     * Keeps the list of the agent.
     */
    public function handle(LimitAgentCommand $command, Actor $actor): bool
    {
        $agent = $this->agents->read($actor, $command->agentId);

        AgentServiceLimit::create($agent->actorId)->limitTo($command->accesses);

        $this->limits->forget();

        return true;
    }
}
