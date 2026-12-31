<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\TellOfGivenUpAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Events\AgentGivenUp;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(TellOfGivenUpAgentCommand::class)]
final readonly class TellOfGivenUpAgentHandler extends CommandHandler
{
    /**
     * Notifies whoever is above the agent.
     *
     * @param  TellOfGivenUpAgentCommand  $command
     * @return Generator<int, BusMessage>
     */
    public function handle(TellOfGivenUpAgentCommand $command): Generator
    {
        foreach (Agent::query()->forActorId($command->actorId)->option() as $agent) {
            yield new AgentGivenUp($command->actorId, $command->records, $agent->tellsOfDropOut());
        }
    }
}
