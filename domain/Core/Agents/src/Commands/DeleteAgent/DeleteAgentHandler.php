<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DeleteAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(DeleteAgentCommand::class)]
final readonly class DeleteAgentHandler extends CommandHandler
{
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
        $actorId = $agent->actor_id;
        $openRunIds = $agent->openRunIds();
        $processIds = Process::query()->onMachineOf($actorId)->pendingInBackground()->oldest('status')->pluck('id');

        $agent->deleteWith($data);

        yield new PushRootStatesCommand($actorId);

        foreach ($processIds as $processId) {
            yield new StopProcessCommand((string) $processId, StopReason::AgentDeleted);
        }

        foreach ($openRunIds as $runId) {
            yield new EndDriverRunCommand($runId);
        }

        yield new MarkActorOfflineCommand($actorId);
    }
}
