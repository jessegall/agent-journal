<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Support\LocalSubagentQueue;
use Domain\Terminals\Support\TerminalRunEnder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class TakeWaitingSubagentsController
{
    public function __construct(private LocalSubagentQueue $subagents, private TerminalRunEnder $runs) {}

    /**
     * The subagents that wait for the run's terminal, each given once. A terminal that cannot start them says so, and
     * then each ends with the reason for its parent.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $waiting = $this->subagents->take(ActAsDriverRun::runOf($request)->actor_id);

        if (! $request->boolean('unable')) {
            return new JsonResponse(['subagents' => $waiting]);
        }

        foreach ($waiting as $subagent) {
            $this->runs->end($subagent->token, __('terminals.subagent.terminal_too_old'));
        }

        return new JsonResponse(['subagents' => []]);
    }
}
