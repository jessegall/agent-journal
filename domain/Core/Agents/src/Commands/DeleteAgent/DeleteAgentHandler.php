<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DeleteAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(DeleteAgentCommand::class)]
final readonly class DeleteAgentHandler extends CommandHandler
{
    /**
     * Deletes the agent; its actor stays and gets the roots of an actor that is no longer an agent.
     *
     * @return Generator<int, PushRootStatesCommand>
     */
    public function handle(Agent $agent): Generator
    {
        $actorId = $agent->actor_id;

        $agent->delete();

        yield new PushRootStatesCommand($actorId);
    }
}
