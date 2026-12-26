<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Drivers\DriverWorkSignals;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Http\Requests\TakeTerminalProcessWorkLegacyRequest;
use Domain\Terminals\Http\Requests\TerminalProcessesRequest;
use Domain\Terminals\Support\LocalAgentQueue;
use Domain\Terminals\Support\LostProcesses;
use Domain\Terminals\Support\MachineMemoryRecorder;
use Domain\Terminals\Support\ProcessorTimeRecorder;
use Domain\Terminals\Support\SettingsLineWriter;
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

    /**
     * A waiter sends this header when the display around its driver can type a line that sets the model, the effort or the
     * window.
     */
    public const string SETTINGS_HEADER = 'Journal-Takes-Settings';

    public function __construct(
        private TerminalProcessQueue $queue,
        private LostProcesses $lost,
        private ProcessorTimeRecorder $times,
        private MachineMemoryRecorder $memory,
        private LocalAgentQueue $children,
        private TerminalRunEnder $runEnder,
        private DriverRunStore $runs,
        private TurnInterrupts $interrupts,
        private WakeTerminalDriverController $wake,
        private DriverWorkSignals $signals,
        private SettingsLineWriter $settingsLines,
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
            foreach ($this->signals->offerTo($request) as $signal) {
                $headers[self::SIGNAL_HEADER] = $signal;
            }
        }

        foreach ($this->children->sendAgainWhenLost($run->actorId) as $child) {
            $this->runEnder->end($child->token, __('terminals.started_agent.never_started'));
        }

        $hasWork = $this->queue->hasWork($run->id);

        if ($hasWork) {
            $work = $this->processesFor($run, $request);
        } else {
            $work = new TerminalProcessWorkData([], []);
        }

        $this->lost->endFor($run->id, $request);

        $this->times->record($run->actorId, $request);
        $this->memory->record($run->actorId, $request);

        $headers = [...$headers, ...$this->memory->answerTo($request)];

        $takesWake = $request->header(self::WAKE_HEADER);
        $isWorking = $this->isWorkingBesideWaiter($run, $request);

        if ($takesWake === null && $isWorking) {
            $headers[self::POLL_HEADER] = 'yes';
        }

        $needsFastPoll = $isWorking
            || $takesWake === 'no'
            || $hasWork
            || $this->children->hasWaiting($run->actorId);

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

        if ($takesWake === 'yes') {
            foreach ($this->settingReply($run, $request, $work, $headers) as $reply) {
                return $reply;
            }
        }

        if ($takesWake === 'yes' && ! $isWorking) {
            foreach ($this->wakeReply($run, $work, $headers) as $reply) {
                return $reply;
            }
        }

        return self::processReply($work, $headers);
    }

    /**
     * The work with the line that sets what a user chose in the journal, which the driver takes also while it works; none
     * without one, or for a waiter that types none.
     *
     * @param  DriverRunContract  $run
     * @param  Request  $request
     * @param  TerminalProcessWorkData  $work
     * @param  array<string, string>  $headers
     * @return Option<JsonResponse>
     */
    private function settingReply(
        DriverRunContract $run,
        Request $request,
        TerminalProcessWorkData $work,
        array $headers,
    ): Option {
        if (! $request->hasHeader(self::SETTINGS_HEADER)) {
            return new None();
        }

        // The effort follows the model, so the waiter comes back soon.
        $headersOfSetting = [
            ...$headers,
            self::POLL_HEADER => 'yes',
            WakeTerminalDriverController::DELIVERY_METHOD_HEADER => WakeTerminalDriverController::SETTINGS_WAY,
        ];

        return $this->settingsLines->takeFor($run->id)->map(self::replyWithLine($work, ?, $headersOfSetting));
    }

    /**
     * The work with the line that starts a turn; none without one.
     *
     * @param  DriverRunContract  $run
     * @param  TerminalProcessWorkData  $work
     * @param  array<string, string>  $headers
     * @return Option<JsonResponse>
     */
    private function wakeReply(DriverRunContract $run, TerminalProcessWorkData $work, array $headers): Option
    {
        $wake = $this->wake->lineFor($run);

        if ($wake->getStatusCode() !== Response::HTTP_OK) {
            return new None();
        }

        foreach (Option::fromValue($wake->headers->get(WakeTerminalDriverController::DELIVERY_METHOD_HEADER)) as $way) {
            $headers[WakeTerminalDriverController::DELIVERY_METHOD_HEADER] = $way;
        }

        return new Some(self::replyWithLine($work, (string) $wake->getContent(), $headers));
    }

    /**
     * The process changes with a line for the driver.
     *
     * @param  TerminalProcessWorkData  $work
     * @param  string  $line
     * @param  array<string, string>  $headers
     * @return JsonResponse
     */
    private static function replyWithLine(TerminalProcessWorkData $work, string $line, array $headers): JsonResponse
    {
        $changes = $work->toArray();

        $reply = [
            ...$changes,
            'line' => $line,
        ];

        return new JsonResponse($reply, headers: $headers);
    }

    /**
     * Lends the waiter only the changes it has yet to acknowledge.
     */
    private function processesFor(DriverRunContract $run, Request $request): TerminalProcessWorkData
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

    /**
     * Whether the driver of the run works on a turn now; never for a waiter that takes its lines in another place.
     */
    private function isWorkingBesideWaiter(DriverRunContract $run, Request $request): bool
    {
        $isElsewhere = $request->header(self::WAKE_HEADER, 'yes') !== 'yes';

        if ($isElsewhere || ! $run->isInTurn) {
            return false;
        }

        $filters = DriverRunFilters::all()->only($run->id)->withActivity();

        return $this->runs->findFirst($filters)
            ->filter(static fn (DriverRunContract $read): bool => $read->isWorkingOnTurn())
            ->isDefined();
    }
}
