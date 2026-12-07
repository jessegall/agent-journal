<?php

declare(strict_types=1);

namespace App\Processes\Execution;

use App\Processes\Contracts\Events\RunEventSink as RunEventsContract;
use App\Processes\Data\ProcessEventFact;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\RunOutcomeRecorder;
use App\Processes\Support\Reads\Contracts\OutputRecorder;
use App\Resolvers\Processes\SegmentRunResolver;
use Carbon\CarbonImmutable;
use PhpOption\Option;

/**
 * Applies a run's events on the server: each one is kept as a numbered process event and moves its segment's record
 * through its legal lifecycle; output goes to the recorder.
 */
final class RunEventSink implements RunEventsContract
{
    /**
     * @var array<string, SegmentRun>
     */
    private array $segments = [];

    private int $sequence = 0;

    public function __construct(
        private readonly ProcessRun $run,
        private readonly OutputRecorder $recorder,
        private readonly RunOutcomeRecorder $outcomes = new RunOutcomeRecorder(),
    ) {}

    public function queued(SegmentKey $segment): void
    {
        if (! $this->note(ProcessEventFact::segmentQueued($segment))) {
            return;
        }

        $this->segments[$segment->name()] = $this->run->createSegmentRun($segment);
    }

    public function started(SegmentKey $segment, int $pid, string $host): void
    {
        $this->recordStart(ProcessEventFact::segmentStarted($segment, $pid), $segment, $host, $pid);
    }

    public function startedInside(SegmentKey $segment, string $host): void
    {
        $this->recordStart(ProcessEventFact::segmentStartedInside($segment), $segment, $host);
    }

    public function output(SegmentKey $segment, OutputStream $stream, string $bytes): void
    {
        $record = $this->segment($segment);
        $this->recorder->append(new CapturedChunk($record, $stream, $bytes, CarbonImmutable::now()));
    }

    public function ended(SegmentKey $segment, SegmentEnd $end, bool $isDrained): void
    {
        if (! $this->note(ProcessEventFact::segmentEnded($segment, $end))) {
            return;
        }

        $record = $this->segment($segment);
        $record->finishProcess($end);
        $record->finishDraining();
        $this->recorder->finish($record, $end);

        if (! $isDrained) {
            $record->markCapture(CaptureStatus::Incomplete);
        }
    }

    public function skipped(SegmentKey $segment, string $controllingResult): void
    {
        if (! $this->note(ProcessEventFact::segmentSkipped($segment, $controllingResult))) {
            return;
        }

        $record = $this->segment($segment);
        $record->skip($controllingResult);
    }

    public function spawnFailed(SegmentKey $segment, string $reason): void
    {
        if (! $this->note(ProcessEventFact::segmentStartFailed($segment, $reason))) {
            return;
        }

        $record = $this->segment($segment);
        $record->failToSpawn($reason);
    }

    public function stopped(SegmentKey $segment, string $reason): void
    {
        if (! $this->note(ProcessEventFact::segmentStopped($segment, $reason))) {
            return;
        }

        $record = $this->segment($segment);
        $record->stop($reason);
    }

    public function lost(SegmentKey $segment): void
    {
        if (! $this->note(ProcessEventFact::segmentLost($segment))) {
            return;
        }

        $record = $this->segment($segment);
        $record->lose();
    }

    public function staleReason(SegmentKey $segment): string
    {
        return $this->run->refresh()->stale_reason;
    }

    public function runStopped(string $reason): void
    {
        if (! $this->note(ProcessEventFact::runStopped($reason))) {
            return;
        }

        $this->run->markStopped($reason);
        $this->outcomes->record($this->run, RunLogicalResult::Stopped, RunResultSource::Signed);
    }

    /**
     * Records the attempt's signed root result once; a replayed event changes nothing, and a run already stopped
     * keeps Stopped as its result.
     */
    public function runFinished(int $rootStatus): void
    {
        $finished = ProcessEventFact::runFinished($rootStatus);

        if (! $this->note($finished)) {
            return;
        }

        if ($this->run->refresh()->isStopped()) {
            return;
        }

        // A stop asked of the run is its intent: the run that then ends, whatever its root's status, ended stopped.
        if ($this->run->isStopRequested()) {
            $this->run->markStopped((string) $this->run->stop_reason);
            $this->outcomes->record($this->run, RunLogicalResult::Stopped, RunResultSource::Signed);

            return;
        }

        $this->run->markEnded();
        $this->outcomes->record($this->run, RunLogicalResult::ofRootStatus($rootStatus), RunResultSource::Signed);
    }

    /**
     * Numbers the next event as the host numbered it, so a replayed event is recognised.
     */
    public function at(int $sequence): self
    {
        $this->sequence = $sequence - 1;

        return $this;
    }

    /**
     * How many bytes of a segment's stream are stored already.
     */
    public function outputOffset(SegmentKey $segment, OutputStream $stream): int
    {
        $offsets = $this->segment($segment)->stream_offsets;

        return Option::fromArraysValue($offsets, $stream->value)->getOrElse(0);
    }

    private function segment(SegmentKey $segment): SegmentRun
    {
        return $this->segments[$segment->name()] ??= SegmentRunResolver::forRunAt(
            $this->run->id,
            $segment->node,
            $segment->attempt,
        )->one()->resolve();
    }

    /**
     * Records a segment's start once: a process with its pid, or one started inside another with none of its own.
     */
    private function recordStart(ProcessEventFact $facts, SegmentKey $segment, string $host, int|null $pid = null): void
    {
        if (! $this->note($facts)) {
            return;
        }

        $record = $this->segment($segment);
        $record->start($host, $pid);
        $this->run->recordSpawn();
    }

    /**
     * Records the event at its place and says whether it is new there; a different event already at that place is
     * kept, and the new one is recorded as a conflict after the run's last event.
     */
    private function note(ProcessEventFact $facts): bool
    {
        $sequence = ++$this->sequence;
        $existing = $this->run->eventAt($sequence);

        if ($existing->isEmpty()) {
            $this->run->createProcessEvent($sequence, $facts);

            return true;
        }

        if ($this->hasDifferentRecordedPayload($existing, $facts)) {
            $next = $this->run->next_event_sequence;
            $this->run->createProcessEvent($next, ProcessEventFact::conflict($sequence, $facts));
        }

        return false;
    }

    /** @param  \PhpOption\Option<*>  $existing */
    private function hasDifferentRecordedPayload(
        \PhpOption\Option $existing,
        \App\Processes\Data\ProcessEventFact $facts,
    ): bool
    {
        return $existing->get()->payload->toArray() !== $facts->toArray();
    }
}
