<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Shell\EndedCommandReader;
use Domain\Terminals\Http\Requests\TerminalCommandsRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\ContainerNotices;
use Domain\Terminals\Support\EndedSubagentReader;
use Domain\Terminals\Support\IdleAgentReader;
use Domain\Terminals\Support\SweptCommandLog;
use Illuminate\Http\JsonResponse;

/**
 * Says which of the commands that run on a user's machine are over, and which of the agents with a container or a copy
 * of a project there, so its terminal clears what is left of them. It writes down what was ended or has no owner.
 */
final readonly class SweepTerminalCommandsController
{
    public function __construct(
        private EndedCommandReader $commands,
        private EndedSubagentReader $subagents,
        private IdleAgentReader $idleAgents,
        private SweptCommandLog $log,
        private ContainerNotices $notices,
    ) {}

    /**
     * Those of the named commands and runs that are over, and of the copies that nobody needs any more. Of an agent that
     * rests the containers are not needed now; of one a user talks with that holds for its test containers only.
     */
    public function __invoke(TerminalCommandsRequest $request): JsonResponse
    {
        $runningIds = $request->runningIds();

        $this->log->record($request->sweptIds());
        $this->log->recordUnowned($this->commands->unownedAmong($runningIds));

        foreach ($request->clearedRunId() as $runId) {
            $this->log->recordContainers($runId, $request->stoppedContainers(), $request->removedContainers());
            $this->notices->notifyStopped($runId, $request->stoppedContainers());
        }

        foreach ($request->sweptRunId() as $runId) {
            $this->log->recordLeft($runId, $request->leftCommand());
        }

        $this->notices->notifyUnused($request->composeProjects());

        $endedRunIds = $this->subagents->endedAmong($request->runIds());

        [$subagents, $agents] = $this->idleAgents
            ->idleAmong(array_values(array_diff($request->runIds(), $endedRunIds)))
            ->partition(static fn (TerminalChat $chat): bool => $chat->parent_actor_id->isDefined());

        return new JsonResponse([
            'ended' => [
                ...$this->commands->endedAmong($runningIds),
                ...$endedRunIds,
                ...$this->subagents->unusedCopiesAmong($request->copyBranches()),
            ],
            'idle' => $subagents->keys(),
            'idleTests' => $agents->keys(),
        ]);
    }
}
