<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunEvents;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\AssessSegmentOutput\AssessSegmentOutputCommand;
use App\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;
use App\Processes\Data\ProcessEventFact;
use App\Processes\Dtos\RunEvent;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\RunEventType;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\ManifestValidator;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use PhpOption\Option;

#[Atomic]

/**
 * Records a batch of the host's events of a run, each once at the place the host numbered it: segments queue, start,
 * end, skip, fail, stop or get lost, and the run stops or finishes with its signed result.
 */
final readonly class RecordRunEventsHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ManifestValidator $manifests,

    ) {}

    /**
     * @return Generator<int, MarkSegmentRunCaptureCommand|RecordRunOutcomeCommand|AssessSegmentOutputCommand, mixed, int>
     */
    public function handle(RecordRunEventsCommand $command): Generator
    {
        $processRun = $this->run->resolve();

        $batch = $command->batch->events;

        foreach ($batch as $event) {
            $followUps = $this->apply($processRun, $event);

            foreach ($followUps as $followUp) {
                yield $followUp;
            }
        }

        foreach ($processRun->segments_awaiting_assessment as $ended) {
            yield new AssessSegmentOutputCommand($ended->process_run_id, $ended->id);
        }

        $this->publishSettlement($processRun, $batch);

        return count($batch);
    }

    /**
     * Records one event and gives the commands it leaves to run: a segment's capture, the run's result.
     *
     * @return list<MarkSegmentRunCaptureCommand|RecordRunOutcomeCommand>
     */
    private function apply(ProcessRun $run, RunEvent $event): array
    {
        if ($event->type === RunEventType::Heartbeat) {
            $run->recordHeartbeat();

            return [];
        }

        if (! $this->note($run, $event->sequence, $event->fact())) {
            return [];
        }

        return match ($event->type) {
            RunEventType::SegmentQueued => $this->queued($run, $event->segmentKey()),
            RunEventType::SegmentStarted => $this->started($run, $event),
            RunEventType::SegmentStartedInside => $this->started($run, $event),
            RunEventType::SegmentEnded => $this->ended($run, $event),
            RunEventType::SegmentSkipped,
            RunEventType::SegmentStartFailed,
            RunEventType::SegmentStopped,
            RunEventType::SegmentLost => $this->closed($this->segmentOf($run, $event), $event),
            RunEventType::RunStopped => $this->runStopped($run, (string) $event->reason),
            RunEventType::RunFinished => $this->runFinished($run, (int) $event->code),
        };
    }

    /**
     * @return list<never>
     */
    private function queued(ProcessRun $run, SegmentKey $segment): array
    {
        $run->createSegmentRun($segment);

        return [];
    }

    /**
     * Records a segment's start: a process with its pid, or one started inside another with none of its own.
     *
     * @return list<never>
     */
    private function started(ProcessRun $run, RunEvent $event): array
    {
        $pid = $event->type === RunEventType::SegmentStarted ? (int) $event->pid : null;

        $this->segmentOf($run, $event)->start((string) $event->host, $pid);
        $run->recordSpawn();

        return [];
    }

    /**
     * Records a segment that ends without its process ending on its own: skipped, failed to start, stopped or lost.
     *
     * @return list<never>
     */
    private function closed(SegmentRun $segment, RunEvent $event): array
    {
        match ($event->type) {
            RunEventType::SegmentSkipped => $segment->skip((string) $event->because),
            RunEventType::SegmentStartFailed => $segment->failToSpawn((string) $event->reason),
            RunEventType::SegmentStopped => $segment->stop((string) $event->reason),
            default => $segment->lose(),
        };

        return [];
    }

    /**
     * @return list<MarkSegmentRunCaptureCommand>
     */
    private function ended(ProcessRun $run, RunEvent $event): array
    {
        $segment = $this->segmentOf($run, $event);
        $segment->finishProcess($event->segmentEnd());
        $segment->finishDraining();

        $capture = $this->captureAfterDraining($segment, $event);

        return [new MarkSegmentRunCaptureCommand($run->id, $segment->id, $capture)];
    }

    /**
     * How complete the segment's capture is: incomplete when its output did not drain.
     */
    private function captureAfterDraining(SegmentRun $segment, RunEvent $event): CaptureStatus
    {
        if ($event->drained !== true) {
            return CaptureStatus::Incomplete;
        }

        return $this->captureOf($segment);
    }

    private function captureOf(SegmentRun $segment): CaptureStatus
    {
        $resource = $segment->load('chunks')->asResource();

        return $this->manifests->stateOf($resource, $resource->chunks);
    }

    /**
     * @return list<RecordRunOutcomeCommand>
     */
    private function runStopped(ProcessRun $run, string $reason): array
    {
        $run->markStopped($reason);

        return [new RecordRunOutcomeCommand($run->id, RunLogicalResult::Stopped, RunResultSource::Signed)];
    }

    /**
     * Records the attempt's signed root result; a run already stopped keeps Stopped as its result.
     *
     * @return list<RecordRunOutcomeCommand>
     */
    private function runFinished(ProcessRun $run, int $rootStatus): array
    {
        if ($run->refresh()->isStopped()) {
            return [];
        }

        if ($run->isStopRequested()) {
            return $this->runStopped($run, (string) $run->stop_reason);
        }

        $run->markEnded();
        $result = RunLogicalResult::ofRootStatus($rootStatus);

        return [new RecordRunOutcomeCommand($run->id, $result, RunResultSource::Signed)];
    }

    private function segmentOf(ProcessRun $run, RunEvent $event): SegmentRun
    {
        return $run->segmentAt($event->segmentKey())->get();
    }

    /**
     * Records the event at its place and says whether it is new there; a different event already at that place is
     * kept, and the new one is recorded as a conflict after the run's last event.
     */
    private function note(ProcessRun $run, int $sequence, ProcessEventFact $facts): bool
    {
        $existing = $run->eventAt($sequence);

        if ($existing->isEmpty()) {
            $run->createProcessEvent($sequence, $facts);

            return true;
        }

        if ($this->hasDifferentRecordedPayload($existing, $facts)) {
            $next = $run->next_event_sequence;
            $run->createProcessEvent($next, ProcessEventFact::conflict($sequence, $facts));
        }

        return false;
    }

    /**
     * @param  Option<*>  $existing
     */
    private function hasDifferentRecordedPayload(Option $existing, ProcessEventFact $facts): bool
    {
        return $existing->get()->payload->toArray() !== $facts->toArray();
    }

    /**
     * @param  list<RunEvent>  $batch
     */
    private function publishSettlement(ProcessRun $processRun, array $batch): void
    {
        if ($this->hasTerminalEvent($batch)) {
            foreach ($processRun->segmentsAtMost(ProcessRun::SEGMENT_LIMIT) as $segment) {
                $processRun->countUpdateOf($segment->id);
            }
        }
    }

    /**
     * @param  list<RunEvent>  $batch
     */
    private function hasTerminalEvent(array $batch): bool
    {
        return array_any($batch, fn (RunEvent $event) => $event->type->isTerminal());
    }
}
