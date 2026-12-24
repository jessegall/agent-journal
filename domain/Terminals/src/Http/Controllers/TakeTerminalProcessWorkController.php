<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Drivers\DriverWorkSignals;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Http\Requests\TakeTerminalProcessWorkLegacyRequest;
use Domain\Terminals\Http\Requests\TerminalProcessesRequest;
use Domain\Terminals\Support\LocalSubagentQueue;
use Domain\Terminals\Support\LostProcesses;
use Domain\Terminals\Support\MachineMemoryRecorder;
use Domain\Terminals\Support\ProcessorTimeRecorder;
use Domain\Terminals\Support\TerminalRunEnder;
use Domain\Terminals\Support\TurnInterrupts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gives the waiter its process changes and interrupt, or a wake line when the waiter can deliver it.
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

    /**
     * Whether the waiter can receive a wake line and has room for it.
     */
    public const string WAKE_HEADER = 'Journal-Takes-Wake';

    /**
     * The waiter asks for a signal and receives its file name and the revision seen before taking work.
     */
    public const string SIGNAL_HEADER = 'Journal-Work-Signal';

    public function __construct(
        private TerminalProcessQueue $queue,
        private LostProcesses $lost,
        private ProcessorTimeRecorder $times,
        private MachineMemoryRecorder $memory,
        private LocalSubagentQueue $subagents,
        private TerminalRunEnder $runs,
        private TurnInterrupts $interrupts,
        private WakeTerminalDriverController $wake,
        private DriverWorkSignals $signals,
    ) {}

    /**
     * The changes due for the run's waiter, or no content while nothing waits.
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
        $usesSignal = $request->header(self::SIGNAL_HEADER) === 'yes';
        $headers = [];

        if ($usesSignal) {
            foreach ($this->signals->offerFor($run) as $signal) {
                $headers[self::SIGNAL_HEADER] = $signal;
            }
        }

        foreach ($this->subagents->sendAgainWhenLost($run->actor_id) as $subagent) {
            $this->runs->end($subagent->token, __('terminals.subagent.never_started'));
        }

        $hasWork = $this->queue->hasWork($run->id);

        if ($hasWork) {
            $work = $this->processesFor($run, $request);
        } else {
            $work = new TerminalProcessWorkData([], []);
        }

        $this->lost->endFor($run, $request);
        $this->times->record($run->actor_id, $request);
        $this->memory->record($run->actor_id, $request);

        $headers = [...$headers, ...$this->memory->answerTo($request)];

        $takesWake = $request->header(self::WAKE_HEADER);
        $isWorking = ($takesWake === null || $takesWake === 'yes') && $run->isWorkingOnTurn();

        if ($takesWake === null && $isWorking) {
            $headers[self::POLL_HEADER] = 'yes';
        }

        $needsFastPoll = $isWorking
            || $takesWake === 'no'
            || $hasWork
            || $this->subagents->hasWaiting($run->actor_id);

        if ($usesSignal && $needsFastPoll) {
            $headers[self::POLL_HEADER] = 'yes';
        }

        if ($request->hasHeader(self::INTERRUPTS_HEADER) && $this->interrupts->takeFor($run)) {
            $headers = [
                ...$headers,
                WakeTerminalDriverController::DELIVERY_METHOD_HEADER => WakeTerminalDriverController::INTERRUPT_WAY,
            ];

            return self::processReply($work, $headers);
        }

        if ($takesWake === 'yes' && ! $isWorking) {
            $wake = $this->wake->lineFor($run);

            if ($wake->getStatusCode() === Response::HTTP_OK) {
                $way = $wake->headers->get(WakeTerminalDriverController::DELIVERY_METHOD_HEADER);

                if ($way !== null) {
                    $headers[WakeTerminalDriverController::DELIVERY_METHOD_HEADER] = $way;
                }

                $body = [...$work->toArray(), 'line' => $wake->getContent()];

                return new JsonResponse($body, headers: $headers);
            }
        }

        return self::processReply($work, $headers);
    }

    /**
     * Lends the waiter only the changes it has yet to acknowledge.
     */
    private function processesFor(DriverRun $run, Request $request): TerminalProcessWorkData
    {
        $starts = $this->queue->waitingStartsOf($run->id);
        $started = $this->lost->startedAmong($starts);
        $live = $this->lost->liveIdsIn($request)->getOrElse([]);

        return $this->queue->take($run->id, $live, $started);
    }

    /**
     * Answers with the available process changes.
     *
     * @param  array<string, string>  $headers
     */
    private static function processReply(TerminalProcessWorkData $work, array $headers): Response|JsonResponse
    {
        if ($work->isEmpty()) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
        }

        return new JsonResponse($work, headers: $headers);
    }
}
