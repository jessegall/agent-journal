<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\TellOfAgentWithoutRoom;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Events\AgentWaitsForRoom;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentRestart;
use Generator;

#[Handles(TellOfAgentWithoutRoomCommand::class)]
final readonly class TellOfAgentWithoutRoomHandler extends CommandHandler
{
    /**
     * Notifies whoever is above the agent, when a next try is planned; giving up is told on its own.
     *
     * @param  TellOfAgentWithoutRoomCommand  $command
     * @return Generator<int, BusMessage>
     */
    public function handle(TellOfAgentWithoutRoomCommand $command): Generator
    {
        foreach (AgentRestart::query()->forActorId($command->actorId)->option() as $restart) {
            foreach ($restart->due_at as $dueAt) {
                foreach (Agent::query()->forActorId($command->actorId)->option() as $agent) {
                    yield new AgentWaitsForRoom($command->actorId, $command->reason, $dueAt, $agent->tellsOfDropOut());
                }
            }
        }
    }
}
