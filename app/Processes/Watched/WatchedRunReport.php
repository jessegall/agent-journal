<?php

declare(strict_types=1);

namespace App\Processes\Watched;

use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Docker\Dtos\ExecState;
use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Commands\RecordRunEvents\RecordRunEventsCommand;
use App\Processes\Data\RunEventBatch;
use App\Processes\Data\RunPart;
use App\Processes\Dtos\PartKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\PartEndType;
use App\Processes\Enums\RunEventType;

/**
 * Reports to the journal what a watched run's supervisor sees, through the same commands a host reports a host run
 * with: its one part queued, started and ended, its output at each stream's offset, and that it still lives.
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
        private readonly JournalCommands $commands,
        private readonly string $runId,
        private readonly PartKey $part,
    ) {}

    public function queued(): void
    {
        $this->send([$this->event(RunEventType::PartQueued)]);
    }

    /**
     * The part's command started inside the container named.
     */
    public function started(string $containerId): void
    {
        $this->send([$this->event(RunEventType::PartStartedInside, ['host' => $containerId])]);
    }

    public function output(OutputStream $stream, string $bytes): void
    {
        $chunk = base64_encode($bytes);

        $this->offsets[$stream->value] = $this->commands->runAsJournal(
            CommandEntry::Application,
            self::ENTRY,
            new RecordRunChunkCommand(
                $this->runId,
                $this->part->node,
                $this->part->attempt,
                $this->part->operation,
                $stream,
                $this->offsets[$stream->value] ?? 0,
                $chunk,
            ),
        );
    }

    public function heartbeat(): void
    {
        $this->send([$this->runEvent(RunEventType::Heartbeat)]);
    }

    /**
     * The part ended as Docker reports its exec, and the run with it; an exec Docker gives no exit code for ended
     * without one.
     */
    public function ended(ExecState $state, bool $isDrained): void
    {
        $hasExited = $state->hasExited();

        $end = $hasExited
            ? [
                'end' => PartEndType::Exited,
                'code' => $state->exitCode,
            ]
            : [
                'end' => PartEndType::Unavailable,
                'reason' => self::NO_EXIT_CODE,
            ];

        $runStatus = $hasExited ? $state->exitCode : self::UNKNOWN_STATUS;

        $this->send([
            $this->event(RunEventType::PartEnded, [...$end, 'drained' => $isDrained]),
            $this->runEvent(RunEventType::RunFinished, ['code' => $runStatus]),
        ]);
    }

    /**
     * The run was asked to stop before its command started, so it never starts.
     */
    public function stoppedBeforeStart(string $reason): void
    {
        $this->send([
            $this->event(RunEventType::PartStopped, ['reason' => $reason]),
            $this->runEvent(RunEventType::RunStopped, ['reason' => $reason]),
        ]);
    }

    /**
     * The command never started, or the supervisor cannot say that it did.
     */
    public function failedToStart(string $reason): void
    {
        $this->send([
            $this->event(RunEventType::PartStartFailed, ['reason' => $reason]),
            $this->runEvent(RunEventType::RunFinished, ['code' => self::NOT_STARTED_STATUS]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed>
     */
    private function event(RunEventType $type, array $facts = []): array
    {
        return $this->runEvent($type, ['part' => RunPart::of($this->part), ...$facts]);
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
