<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Http\Requests\TakeTerminalProcessWorkLegacyRequest;
use Domain\Terminals\Http\Requests\TerminalProcessesRequest;
use Domain\Terminals\Support\LocalSubagentQueue;
use Domain\Terminals\Support\LostProcesses;
use Domain\Terminals\Support\ProcessorTimeRecorder;
use Domain\Terminals\Support\TerminalRunEnder;
use Domain\Terminals\Support\TurnInterrupts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gives the waiter the process changes waiting for its terminal, and an interrupt when the user stopped the turn its
 * driver works on.
 */
final readonly class TakeTerminalProcessWorkController
{
    /**
     * A response with this header tells the waiter to poll for process work.
     */
    public const string POLL_HEADER = 'Journal-Poll-Processes';

    /**
     * A waiter that sends this header delivers an interrupt that comes with process work; an older one would lose it.
     */
    public const string INTERRUPTS_HEADER = 'Journal-Takes-Interrupts';

    public function __construct(
        private TerminalProcessQueue $queue,
        private LostProcesses $lost,
        private ProcessorTimeRecorder $times,
        private LocalSubagentQueue $subagents,
        private TerminalRunEnder $runs,
        private TurnInterrupts $interrupts,
    ) {}

    /**
     * The process starts and stops due for the run's waiter, lent until its terminal has them, or no content.
     */
    public function __invoke(TerminalProcessesRequest $request): Response|JsonResponse
    {
        return $this->takeWork($request);
    }

    /**
     * The process work requested by an older terminal bundle.
     *
     * @deprecated New terminal bundles use the renamed route.
     */
    public function legacy(TakeTerminalProcessWorkLegacyRequest $request): Response|JsonResponse
    {
        return $this->takeWork($request);
    }

    /**
     * The work due for the caller's run and the signals to return with it.
     */
    private function takeWork(Request $request): Response|JsonResponse
    {
        $run = ActAsDriverRun::runOf($request);

        foreach ($this->subagents->sendAgainWhenLost($run->actor_id) as $subagent) {
            $this->runs->end($subagent->token, __('terminals.subagent.never_started'));
        }

        $startedIds = $this->lost->startedAmong($this->queue->waitingStartsOf($run->id));
        $work = $this->queue->take($run->id, $this->lost->liveIdsIn($request)->getOrElse([]), $startedIds);
        $this->lost->endFor($run, $request);
        $this->times->record($run->actor_id, $request);

        $headers = $run->isWorkingOnTurn() ? [self::POLL_HEADER => 'yes'] : [];

        if ($request->hasHeader(self::INTERRUPTS_HEADER) && $this->interrupts->takeFor($run)) {
            $headers = [
                ...$headers,
                WakeTerminalDriverController::DELIVERY_METHOD_HEADER => WakeTerminalDriverController::INTERRUPT_WAY,
            ];
        }

        if ($work->isEmpty()) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
        }

        return new JsonResponse($work, headers: $headers);
    }
}
