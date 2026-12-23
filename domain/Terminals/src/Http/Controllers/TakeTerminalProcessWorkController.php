<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Support\LocalSubagentQueue;
use Domain\Terminals\Support\LostProcesses;
use Domain\Terminals\Support\ProcessorTimeRecorder;
use Domain\Terminals\Support\TerminalRunEnder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gives the waiter the process changes waiting for its terminal.
 */
final readonly class TakeTerminalProcessWorkController
{
    /**
     * A response with this header tells the waiter to poll for process work.
     */
    public const string POLL_HEADER = 'Journal-Poll-Processes';

    public function __construct(
        private TerminalProcessQueue $queue,
        private LostProcesses $lost,
        private ProcessorTimeRecorder $times,
        private LocalSubagentQueue $subagents,
        private TerminalRunEnder $runs,
    ) {}

    /**
     * The process starts and stops due for the run's agent, lent until its terminal has them, or no content.
     */
    public function __invoke(Request $request): Response|JsonResponse
    {
        $run = ActAsDriverRun::runOf($request);

        foreach ($this->subagents->sendAgainWhenLost($run->actor_id) as $subagent) {
            $this->runs->end($subagent->token, __('terminals.subagent.never_started'));
        }

        $startedIds = $this->lost->startedAmong($this->queue->waitingStartsOf($run->actor_id));
        $work = $this->queue->take($run->actor_id, $this->lost->liveIdsIn($request)->getOrElse([]), $startedIds);
        $this->lost->endFor($run, $request);
        $this->times->record($run->actor_id, $request);

        $headers = $run->isWorkingOnTurn() ? [self::POLL_HEADER => 'yes'] : [];

        if ($work->isEmpty()) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
        }

        return new JsonResponse($work, headers: $headers);
    }

    /**
     * The process work requested by an older terminal bundle.
     *
     * @param  Request  $request
     * @return Response|JsonResponse
     *
     * @deprecated New terminal bundles use the renamed route.
     */
    public function legacy(Request $request): Response|JsonResponse
    {
        return $this($request);
    }
}
