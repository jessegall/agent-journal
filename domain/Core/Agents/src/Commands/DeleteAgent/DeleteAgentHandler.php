<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DeleteAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentWorkEnder;
use Generator;

#[Handles(DeleteAgentCommand::class)]
final readonly class DeleteAgentHandler extends CommandHandler
{
    public function __construct(private AgentWorkEnder $ender) {}

    /**
     * Deletes the agent, and ends the processes and runs it still had open; its actor stays and gets the roots of an
     * actor that is no longer an agent. It goes offline at once, so its container goes too.
     *
     * @param  Agent  $agent
     * @param  DeleteAgentData  $data
     * @return Generator<int, PushRootStatesCommand|StopProcessCommand|EndDriverRunCommand|MarkActorOfflineCommand>
     */
    public function handle(Agent $agent, DeleteAgentData $data): Generator
    {
        $ending = $this->ender->commandsFor($agent, StopReason::AgentDeleted);

        $agent->deleteWith($data);

        yield new PushRootStatesCommand($agent->actor_id);

        foreach ($ending as $command) {
            yield $command;
        }
    }
}
