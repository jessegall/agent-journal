<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Options\Option;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Http\Requests\TerminalAgentsRequest;
use Domain\Terminals\Support\LocalAgentAccountChooser;
use Domain\Terminals\Support\LocalAgentQueue;
use Domain\Terminals\Support\TerminalRunEnder;
use Illuminate\Http\JsonResponse;

final readonly class TakeWaitingAgentsController
{
    public function __construct(
        private LocalAgentQueue $children,
        private TerminalRunEnder $runs,
        private LocalAgentAccountChooser $accounts,
    ) {}

    /**
     * The child agents that wait for the run's terminal, each given once. One that cannot start them ends each with the
     * reason for its parent, and an older one, without logins of the journal, starts them on the user's own.
     */
    public function __invoke(TerminalAgentsRequest $request): JsonResponse
    {
        $parentActorId = ActAsDriverRun::runOf($request)->actorId;

        foreach (Option::fromValue($request->string('started')->value()) as $started) {
            $this->children->acknowledge($parentActorId, explode(',', $started));

            return new JsonResponse(['subagents' => []]);
        }

        return new JsonResponse(['subagents' => $this->startableFor($parentActorId, $request)]);
    }

    /**
     * The waiting child agents the run's terminal can start.
     *
     * @param  string  $parentActorId
     * @param  TerminalAgentsRequest  $request
     * @return list<TerminalAgentStartData>
     */
    private function startableFor(string $parentActorId, TerminalAgentsRequest $request): array
    {
        $waiting = $this->children->take($parentActorId);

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
     * Moves each of the child agents to its user's own login.
     *
     * @param  list<TerminalAgentStartData>  $waiting
     * @return void
     */
    private function moveAllToLocal(array $waiting): void
    {
        foreach ($waiting as $child) {
            $this->accounts->moveToLocal($child);
        }
    }

    /**
     * Ends each of the child agents with the reason its terminal cannot start it.
     *
     * @param  string  $parentActorId
     * @param  list<TerminalAgentStartData>  $waiting
     * @return void
     */
    private function endAll(string $parentActorId, array $waiting): void
    {
        foreach ($waiting as $child) {
            $this->runs->end($child->token, __('terminals.started_agent.terminal_too_old'));
        }

        $sessions = array_map(static fn (TerminalAgentStartData $child): string => $child->session, $waiting);

        $this->children->acknowledge($parentActorId, $sessions);
    }
}
