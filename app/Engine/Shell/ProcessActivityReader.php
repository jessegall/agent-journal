<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\ProcessActivityData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Progress\ProcessProgressReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what a running background process does now. Of a command its driver moved to the background only the driver has
 * the output.
 */
#[Scoped]
final readonly class ProcessActivityReader
{
    /**
     * The most characters shown of a line a process printed.
     */
    private const int LINE_CHARACTERS_LIMIT = 160;

    public function __construct(
        private ProcessMachineResolver $machines,
        private ShellSegmentReader $segments,
        private ProcessorTimeCache $times,
        private ProcessProgressReader $progress,
    ) {}

    /**
     * How long the process runs, when it last printed and whether it uses the processor.
     */
    public function activityOf(Process $process): ProcessActivityData
    {
        $segments = $this->segments->segmentsOfCall($process->tool_call_id);

        return ProcessActivityData::from([
            'minutesRunning' => $process->minutesRunning(),
            'isOutputKnown' => ! $process->isMovedByDriver(),
            'processorUse' => $this->times->useOf($process->machineActorId(), $segments->ids()),
            'minutesSilent' => $this->minutesSilentOf($process),
        ]);
    }

    /**
     * Whether the process used no processor time and printed nothing for the minutes, though it is not meant to wait;
     * not while one of the two is unknown.
     */
    public function isIdleFor(Process $process, int $minutes): bool
    {
        $isLeftAlone = $process->isMovedByDriver() || $process->isMeantToWait() || $process->isWaiting();

        if ($isLeftAlone || ! $process->review()->hasRunFor($minutes)) {
            return false;
        }

        $actorId = $process->machineActorId();
        $latest = now()->subMinutes($minutes)->getTimestamp();

        $hasPrinted = $this->machineOf($process)->lastPrintedAt()
            ->filter(static fn (int $at): bool => $at > $latest)
            ->isDefined();

        $isUnused = $this->times->idleSince($actorId, $process->id)
            ->filter(static fn (int $since): bool => $since <= $latest)
            ->isDefined();

        return $isUnused && ! $hasPrinted;
    }

    /**
     * The start of the last line the process printed; none when it printed nothing the journal has.
     *
     * @param  Process  $process
     * @return Option<string>
     */
    public function lastLineOf(Process $process): Option
    {
        return $this->machineOf($process)->output()
            ->map($this->progress->withoutSequences(...))
            ->map(static fn (string $output): array => preg_split('/\R/', trim($output)) ?: [])
            ->map(static fn (array $lines): string => trim((string) array_last($lines)))
            ->filter(filled(...))
            ->map(mb_strimwidth(?, 0, self::LINE_CHARACTERS_LIMIT, '…'));
    }

    /**
     * The whole minutes since the process last printed something; none when it printed nothing.
     *
     * @param  Process  $process
     * @return Option<int>
     */
    private function minutesSilentOf(Process $process): Option
    {
        $now = now()->getTimestamp();

        return $this->machineOf($process)->lastPrintedAt()
            ->map(static fn (int $at): int => intdiv(max(0, $now - $at), 60));
    }

    /**
     * The machine the process runs on.
     */
    private function machineOf(Process $process): ProcessMachine
    {
        return $this->machines->at($process->location());
    }
}
