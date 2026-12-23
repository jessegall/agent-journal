<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Shell\EndedCommandReader;
use Domain\Terminals\Http\Requests\TerminalCommandsRequest;
use Domain\Terminals\Support\EndedSubagentReader;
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
        private SweptCommandLog $log,
    ) {}

    /**
     * Those of the named commands and runs that are over, and of the copies that nobody needs any more.
     */
    public function __invoke(TerminalCommandsRequest $request): JsonResponse
    {
        $runningIds = $request->runningIds();

        $this->log->record($request->sweptIds());
        $this->log->recordUnowned($this->commands->unownedAmong($runningIds));

        foreach ($request->clearedRunId() as $runId) {
            $this->log->recordContainers($runId, $request->stoppedContainers(), $request->removedContainers());
        }

        return new JsonResponse([
            'ended' => [
                ...$this->commands->endedAmong($runningIds),
                ...$this->subagents->endedAmong($request->runIds()),
                ...$this->subagents->unusedCopiesAmong($request->copyBranches()),
            ],
        ]);
    }
}
