<?php

declare(strict_types=1);

namespace App\Processes\Watched;

use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Docker\Dtos\ExecState;
use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Commands\RecordRunEvents\RecordRunEventsCommand;
use App\Processes\Data\RunEventBatch;
use App\Processes\Data\RunSegment;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\RunEventType;
use App\Processes\Enums\SegmentEndType;
use App\Processes\Models\ProcessRun;
use PhpOption\Option;

/**
 * Reports to the journal what a watched run's supervisor sees, through the same commands a host reports a host run
 * with: its one segment queued, started and ended, its output at each stream's offset, and that it still lives.
 */
final class WatchedRunReport
{
    /**
     * The trusted entry the supervisor reports under, as the journal itself.
     */
    public const string ENTRY = 'watched process supervisor';

    /**
     * The exit status a shell gives a command it could not run.
     */
    private const int NOT_STARTED_STATUS = 127;

    /**
     * The status the run ends with when Docker gave no exit code for its command.
     */
    private const int UNKNOWN_STATUS = 255;

    private const string NO_EXIT_CODE = 'Docker gave no exit code for the ended command.';

    private int $sequence = 0;

    /**
     * @var array<value-of<OutputStream>, int> the bytes of each stream the journal holds
     */
    private array $offsets = [];

    public function __construct(
        private readonly JournalCommandDispatcher $commands,
        private readonly string $runId,
        private readonly SegmentKey $segment,
    ) {}

    public function queued(): void
    {
        $this->send([$this->event(RunEventType::SegmentQueued)]);
    }

    /**
     * The segment's command started inside the container named.
     */
    public function started(string $containerId): void
    {
        $this->send([$this->event(RunEventType::SegmentStartedInside, ['host' => $containerId])]);
    }

    public function output(OutputStream $stream, string $bytes): void
    {
        $chunk = base64_encode($bytes);
        $offset = Option::fromArraysValue($this->offsets, $stream->value)->getOrElse(0);

        $this->offsets[$stream->value] = $this->commands->runAsJournal(
            CommandEntry::Application,
            self::ENTRY,
            new RecordRunChunkCommand(
                $this->runId,
                node: $this->segment->node,
                attempt: $this->segment->attempt,
                operation: $this->segment->operation,
                stream: $stream,
                offset: $offset,
                bytes: $chunk,
            ),
        )->get();
    }

    public function heartbeat(): void
    {
        $this->send([$this->runEvent(RunEventType::Heartbeat)]);
    }

    /**
     * The segment ended as Docker reports its exec, and the run with it; an exec Docker gives no exit code for ended
     * without one.
     */
    public function ended(ExecState $state, bool $isDrained): void
    {
        $hasExited = $state->hasExited();

        $end = $hasExited
            ? [
                'end' => SegmentEndType::Exited,
                'code' => $state->exitCode,
            ]
            : [
                'end' => SegmentEndType::Unavailable,
                'reason' => self::NO_EXIT_CODE,
            ];

        $runStatus = $hasExited ? $state->exitCode : self::UNKNOWN_STATUS;

        $this->send([
            $this->event(RunEventType::SegmentEnded, [...$end, 'drained' => $isDrained]),
            $this->runEvent(RunEventType::RunFinished, ['code' => $runStatus]),
        ]);
    }

    /**
     * The run was asked to stop before its command started, so it never starts.
     */
    public function stoppedBeforeStart(ProcessRun $run): void
    {
        $reason = (string) $run->stop_reason;

        $this->send([
            $this->event(RunEventType::SegmentStopped, ['reason' => $reason]),
            $this->runEvent(RunEventType::RunStopped, ['reason' => $reason]),
        ]);
    }

    /**
     * The command never started, or the supervisor cannot say that it did.
     */
    public function failedToStart(string $reason): void
    {
        $this->send([
            $this->event(RunEventType::SegmentStartFailed, ['reason' => $reason]),
            $this->runEvent(RunEventType::RunFinished, ['code' => self::NOT_STARTED_STATUS]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed>
     */
    private function event(RunEventType $type, array $facts = []): array
    {
        return $this->runEvent($type, ['segment' => RunSegment::of($this->segment), ...$facts]);
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed>
     */
    private function runEvent(RunEventType $type, array $facts = []): array
    {
        return [
            'sequence' => ++$this->sequence,
            'type' => $type,
            ...$facts,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $events
     */
    private function send(array $events): void
    {
        $batch = RunEventBatch::from(['events' => $events])->toJson();

        $this->commands->runAsJournal(
            CommandEntry::Application,
            self::ENTRY,
            new RecordRunEventsCommand($this->runId, $batch),
        );
    }
}
