<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Http\Requests\TerminalSubagentsRequest;
use Domain\Terminals\Support\LocalSubagentQueue;
use Domain\Terminals\Support\TerminalRunEnder;
use Illuminate\Http\JsonResponse;

final readonly class TakeWaitingSubagentsController
{
    public function __construct(private LocalSubagentQueue $subagents, private TerminalRunEnder $runs) {}

    /**
     * The subagents that wait for the run's terminal, each given once. A terminal that cannot start them says so, and
     * then each ends with the reason for its parent.
     */
    public function __invoke(TerminalSubagentsRequest $request): JsonResponse
    {
        $parentActorId = ActAsDriverRun::runOf($request)->actor_id;

        if ($request->filled('started')) {
            $this->subagents->acknowledge($parentActorId, explode(',', $request->string('started')->value()));

            return new JsonResponse(['subagents' => []]);
        }

        $waiting = $this->subagents->take($parentActorId);

        if (! $request->boolean('unable')) {
            return new JsonResponse(['subagents' => $waiting]);
        }

        foreach ($waiting as $subagent) {
            $this->runs->end($subagent->token, __('terminals.subagent.terminal_too_old'));
        }

        $this->subagents->acknowledge(
            $parentActorId,
            array_map(static fn ($subagent): string => $subagent->session, $waiting),
        );

        return new JsonResponse(['subagents' => []]);
    }
}
