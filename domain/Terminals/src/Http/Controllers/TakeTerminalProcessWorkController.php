<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Drivers\DriverWorkSignals;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Dto\WaiterAbilities;
use Domain\Terminals\Dto\WaiterReply;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Requests\TerminalProcessesRequest;
use Domain\Terminals\Support\DriverLineTaker;
use Domain\Terminals\Support\JournalStartReader;
use Domain\Terminals\Support\LocalAgentQueue;
use Domain\Terminals\Support\LostStarts;
use Domain\Terminals\Support\LowPriorityRecorder;
use Domain\Terminals\Support\MachineMark;
use Domain\Terminals\Support\MachineMemoryRecorder;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\ProcessWorkTaker;
use Domain\Terminals\Support\TerminalAccountChange;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Support\TurnUsageReporter;
use Domain\Terminals\Support\WaiterMachine;
use Domain\Terminals\Support\WaiterReportRecorder;
use Domain\Terminals\Support\WaiterRunReader;
use Domain\Terminals\Support\WantedStarts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gives the waiter its process changes and interrupt, or a wake line when the waiter can deliver it.
 */
final readonly class TakeTerminalProcessWorkController
{
    public function __construct(
        private TerminalProcessQueue $queue,
        private DriverWorkSignals $signals,
        private LostStarts $lostStarts,
        private ProcessWorkTaker $work,
        private WaiterReportRecorder $reports,
        private MachineMemoryRecorder $memory,
        private WaiterRunReader $runs,
        private LocalAgentQueue $agents,
        private DriverLineTaker $lines,
        private JournalStartReader $start,
        private WaiterMachine $machines,
        private WantedStarts $wanted,
        private LowPriorityRecorder $priority,
        private TerminalUpdateOffer $offers,
        private TerminalBundle $bundle,
        private TerminalAccountChange $accountChanges,
        private TurnUsageReporter $usage,
        private MachinePresence $presence,
    ) {}

    /**
     * The changes due for the run's waiter, or no content while nothing waits.
     */
    public function __invoke(TerminalProcessesRequest $request): Response|JsonResponse
    {
        $this->usage->report(ActAsDriverRun::runOf($request), $request->usageReport());

        return $this->takeWork($request);
    }

    /**
     * The work due for the caller's run, with the line its driver has to get now. The signal is read before the work,
     * as what comes in between has to change it.
     */
    private function takeWork(Request $request): Response|JsonResponse
    {
        $run = ActAsDriverRun::runOf($request);
        $waiter = WaiterAbilities::in($request);
        $signal = ActAsDriverRun::recordOf($request)->workSignal();
        $signals = $this->offeredSignals($waiter, $run, $signal);

        $this->lostStarts->endFor($run->actorId);

        $hasWork = $this->queue->hasWork($run->id);
        $work = $this->workFor($hasWork, $run, $request);

        $this->reports->record($run, $request);

        $reply = new WaiterReply($work, $this->memory->answerTo($request));

        foreach ($this->start->startedAt() as $startedAt) {
            $reply = $reply->with(WaiterHeader::StartedAt, (string) $startedAt);
        }

        foreach ($signals as $signal) {
            $reply = $reply->with(WaiterHeader::WorkSignal, $signal);
        }

        if ($this->wanted->isAskedToLeave($run->id)) {
            $reply = $reply->with(WaiterHeader::Leave, 'yes')->pollSoon();
        } elseif (! $hasWork && $this->priority->mayEnd($run, $request)) {
            $reply = $reply->with(WaiterHeader::Leave, 'yes');
        }

        foreach (MachineMark::in($request) as $mark) {
            $this->machines->keep($run->id, $mark, MachineMark::nameIn($request), MachineMark::startIn($request));

            $this->presence->note($mark);

            if ($this->wanted->waitOn($mark)) {
                $reply = $reply->with(WaiterHeader::WaitingStarts, 'yes')
                    ->with(WaiterHeader::StartsNoted, (string) $this->wanted->notedAt($mark));
            }
        }

        $isWorking = $this->runs->isWorkingBeside($run, $waiter);
        $isWaitedFor = $hasWork || $this->hasUnsignalledAgent($run, $waiter);

        if ($waiter->asksAgainSoon($isWorking, $isWaitedFor)) {
            $reply = $reply->pollSoon();
        }

        if (WaiterHeader::TakesUpdateQuestion->in($request)->isDefined() && $this->offers->takeQuestionFor($run)) {
            // Read only for a question, as every file of the bundle is read for it.
            $reply = $reply->withUpdateQuestion($this->bundle->digest());
        }

        // Before any line, as the program that would get it ends.
        foreach ($this->accountChanges->takeFor($run, $request) as $code) {
            return $reply->with(WaiterHeader::ChangeAccount, $code)->toResponse();
        }

        return $this->lines->addTo($reply, $run, $waiter, $isWorking)->toResponse();
    }

    /**
     * Whether an agent waits to be started that changes no signal, for a waiter that only watches its signal.
     */
    private function hasUnsignalledAgent(DriverRunContract $run, WaiterAbilities $waiter): bool
    {
        return $waiter->usesSignal && $this->agents->hasWaiting($run->actorId);
    }

    /**
     * The signals for a waiter that uses them.
     *
     * @param  WaiterAbilities  $waiter
     * @param  DriverRunContract  $run
     * @param  mixed  $signal
     * @return Option<mixed>
     */
    private function offeredSignals(WaiterAbilities $waiter, DriverRunContract $run, mixed $signal): Option
    {
        if (! $waiter->usesSignal) {
            return new None();
        }

        return $this->signals->offerTo($run->id, $signal);
    }

    /**
     * The work of the run, empty when there is none.
     */
    private function workFor(bool $hasWork, DriverRunContract $run, Request $request): TerminalProcessWorkData
    {
        if ($hasWork) {
            return $this->work->takeFor($run, $request);
        }

        return new TerminalProcessWorkData([], []);
    }
}
