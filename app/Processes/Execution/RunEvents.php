<?php

declare(strict_types=1);

namespace App\Processes\Execution;

use App\Processes\Contracts\Events\RunEvents as RunEventsContract;
use App\Processes\Data\ProcessEventFacts;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\PartEnd;
use App\Processes\Dtos\PartKey;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessEvent;
use App\Processes\Models\ProcessRun;
use App\Processes\RunOutcomes;
use App\Processes\Support\Reads\Contracts\OutputRecorder;
use Carbon\CarbonImmutable;

/**
 * Applies a run's events on the server: each one is kept as a numbered process event and moves its part's record
 * through its legal lifecycle; output goes to the recorder.
 */
final class RunEvents implements RunEventsContract
{
    /**
     * @var array<string, PartRun>
     */
    private array $parts = [];

    private int $sequence = 0;

    public function __construct(
        private readonly ProcessRun $run,
        private readonly OutputRecorder $recorder,
        private readonly RunOutcomes $outcomes = new RunOutcomes(),
    ) {}

    public function queued(PartKey $part): void
    {
        if (! $this->note(ProcessEventFacts::partQueued($part))) {
            return;
        }

        $this->parts[$part->name()] = PartRun::create($this->run, $part);
    }

    public function started(PartKey $part, int $pid, string $host): void
    {
        $this->recordStart(ProcessEventFacts::partStarted($part, $pid), $part, $host, $pid);
    }

    public function startedInside(PartKey $part, string $host): void
    {
        $this->recordStart(ProcessEventFacts::partStartedInside($part), $part, $host, null);
    }

    public function output(PartKey $part, OutputStream $stream, string $bytes): void
    {
        $record = $this->part($part);
        $this->recorder->append(new CapturedChunk($record, $stream, $bytes, CarbonImmutable::now()));
    }

    public function ended(PartKey $part, PartEnd $end, bool $isDrained): void
    {
        if (! $this->note(ProcessEventFacts::partEnded($part, $end))) {
            return;
        }

        $record = $this->part($part);
        $record->finishProcess($end);
        $record->finishDraining();
        $this->recorder->finish($record, $end);

        if (! $isDrained) {
            $record->markCapture(CaptureStatus::Incomplete);
        }
    }

    public function skipped(PartKey $part, string $controllingResult): void
    {
        if (! $this->note(ProcessEventFacts::partSkipped($part, $controllingResult))) {
            return;
        }

        $record = $this->part($part);
        $record->skip($controllingResult);
    }

    public function spawnFailed(PartKey $part, string $reason): void
    {
        if (! $this->note(ProcessEventFacts::partStartFailed($part, $reason))) {
            return;
        }

        $record = $this->part($part);
        $record->failToSpawn($reason);
    }

    public function stopped(PartKey $part, string $reason): void
    {
        if (! $this->note(ProcessEventFacts::partStopped($part, $reason))) {
            return;
        }

        $record = $this->part($part);
        $record->stop($reason);
    }

    public function lost(PartKey $part): void
    {
        if (! $this->note(ProcessEventFacts::partLost($part))) {
            return;
        }

        $record = $this->part($part);
        $record->lose();
    }

    public function staleReason(PartKey $part): string
    {
        return $this->run->refresh()->stale_reason;
    }

    public function runStopped(string $reason): void
    {
        if (! $this->note(ProcessEventFacts::runStopped($reason))) {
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
        if (! $this->note(ProcessEventFacts::runFinished($rootStatus)) || $this->run->refresh()->isStopped()) {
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
     * How many bytes of a part's stream are stored already.
     */
    public function outputOffset(PartKey $part, OutputStream $stream): int
    {
        return $this->part($part)->stream_offsets[$stream->value] ?? 0;
    }

    private function part(PartKey $part): PartRun
    {
        return $this->parts[$part->name()] ??= PartRun::query()
            ->ofProcessRun($this->run->id)
            ->atNode($part->node)
            ->withAttempt($part->attempt)
            ->firstOrFail();
    }

    /**
     * Keeps the event under its number and reports whether it is new: a repeat or a conflicting event changes nothing.
     */
    /**
     * Records a part's start once: a process with its pid, or one started inside another with none of its own.
     */
    private function recordStart(ProcessEventFacts $facts, PartKey $part, string $host, int|null $pid): void
    {
        if (! $this->note($facts)) {
            return;
        }

        $record = $this->part($part);
        $record->start($host, $pid);
        $this->run->recordSpawn();
    }

    private function note(ProcessEventFacts $facts): bool
    {
        $event = ProcessEvent::create($this->run, ++$this->sequence, $facts);

        return $event->wasRecentlyCreated && $event->sequence === $this->sequence;
    }
}
