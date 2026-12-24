<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Options\Option;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Data\TerminalSubagentStartData;
use Domain\Terminals\Http\Requests\TerminalSubagentsRequest;
use Domain\Terminals\Support\LocalSubagentAccountChooser;
use Domain\Terminals\Support\LocalSubagentQueue;
use Domain\Terminals\Support\TerminalRunEnder;
use Illuminate\Http\JsonResponse;

final readonly class TakeWaitingSubagentsController
{
    public function __construct(
        private LocalSubagentQueue $subagents,
        private TerminalRunEnder $runs,
        private LocalSubagentAccountChooser $accounts,
    ) {}

    /**
     * The subagents that wait for the run's terminal, each given once. One that cannot start them ends each with the
     * reason for its parent, and an older one, without logins of the journal, starts them on the user's own.
     */
    public function __invoke(TerminalSubagentsRequest $request): JsonResponse
    {
        $parentActorId = ActAsDriverRun::runOf($request)->actor_id;

        foreach (Option::fromValue($request->string('started')->value()) as $started) {
            $this->subagents->acknowledge($parentActorId, explode(',', $started));

            return new JsonResponse(['subagents' => []]);
        }

        return new JsonResponse(['subagents' => $this->startableFor($parentActorId, $request)]);
    }

    /**
     * The waiting subagents the run's terminal can start.
     *
     * @param  string  $parentActorId
     * @param  TerminalSubagentsRequest  $request
     * @return list<TerminalSubagentStartData>
     */
    private function startableFor(string $parentActorId, TerminalSubagentsRequest $request): array
    {
        $waiting = $this->subagents->take($parentActorId);

        if ($request->boolean('unable')) {
            $this->endAll($parentActorId, $waiting);

            return [];
        }

        if (! $request->boolean('logins')) {
            $this->moveAllToLocal($waiting);
        }

        return $waiting;
    }

    /**
     * Moves each of the subagents to its user's own login.
     *
     * @param  list<TerminalSubagentStartData>  $waiting
     * @return void
     */
    private function moveAllToLocal(array $waiting): void
    {
        foreach ($waiting as $subagent) {
            $this->accounts->moveToLocal($subagent);
        }
    }

    /**
     * Ends each of the subagents with the reason its terminal cannot start it.
     *
     * @param  string  $parentActorId
     * @param  list<TerminalSubagentStartData>  $waiting
     * @return void
     */
    private function endAll(string $parentActorId, array $waiting): void
    {
        foreach ($waiting as $subagent) {
            $this->runs->end($subagent->token, __('terminals.subagent.terminal_too_old'));
        }

        $sessions = array_map(static fn (TerminalSubagentStartData $subagent): string => $subagent->session, $waiting);

        $this->subagents->acknowledge($parentActorId, $sessions);
    }
}
