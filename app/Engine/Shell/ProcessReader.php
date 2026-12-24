<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Option;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\QueueSlotHolder;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Progress\ProcessProgressReader;
use App\Engine\Shell\Resources\ProcessResource;
use Override;

/**
 * Reads the shell commands agents ran.
 */
final readonly class ProcessReader implements Contracts\ProcessReader
{
    /**
     * The most processes listed at once, and the most lines shown of each.
     */
    private const int PROCESSES_LIMIT = 50;

    private const int LINES_LIMIT = 200;

    public function __construct(
        private ActorNameReader $names,
        private DriverRegistry $drivers,
        private ProcessStartReader $starts,
        private QueueSlotReader $slots,
        private MemoryWaits $waits,
        private ProcessProgressReader $progress,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $processId, int $linesLimit): ProcessObservation
    {
        $process = Process::query()->withOutputEnd()->withReference($processId)->option();

        return $this->observationOf($process->getOrThrow(RecordMissing::of(Process::class)), $linesLimit);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function progressOf(ProcessResource $process): ProcessObservation
    {
        $found = Process::query()->whereKey($process->id)->firstOrFail();

        return $this->seenAs($found, $process);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function observation(string $processId, string $runId, string $actorId): Option
    {
        return Process::query()->withOutputEnd()->forRun($runId, $actorId)->whereKey($processId)->option()
            ->map($this->observationOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandOf(string $processId): Option
    {
        return Process::findById($processId)
            ->map(static fn (Process $found): string => $found->command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endsOf(array $processIds): array
    {
        $processes = Process::query()->withOutputEnd()->withMachineRuns()->findMany($processIds);
        $ends = [];

        foreach ($processes as $process) {
            $ends[] = $this->seenAs($process, $this->withOutputEnd($process));
        }

        return $ends;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function backgroundProcessOf(string $subject, string $processId): Option
    {
        $process = Process::query()->inBackgroundOf($subject)->whereKey($processId)->option();

        return $process->map($this->withOutput(...))->map($this->withoutSequences(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function wholeObservationOf(string $subject, string $processId): Option
    {
        return Process::query()->inRunsFor($subject)->whereKey($processId)->option()
            ->map($this->observationWithOutput(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function originOf(string $processId): Option
    {
        return Process::query()->withoutOutput()->whereKey($processId)->option()
            ->flatMap(static fn (Process $process): Option => $process->origin());
    }

    /**
     * Whether a process is running or queued in one of the folders.
     *
     * @param  list<string>  $folders
     * @return bool
     */
    public function hasRunningIn(array $folders): bool
    {
        return Process::query()->runningInFolders($folders)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runningInBackgroundOf(string $actorId): array
    {
        return Process::query()->forActor($actorId)->inRuns()->pendingInBackground()->get()->map->asResource()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startedInBackgroundOf(string $actorId): array
    {
        return Process::query()->forActor($actorId)->inRuns()->pendingInBackground()->get()
            ->filter($this->starts->isHandedOver(...))->map->asResource()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inBackgroundOf(string $subject): array
    {
        return Process::query()
            ->inBackgroundOf($subject)
            ->withOutputEnd()
            ->newestFirst()
            ->limit(self::PROCESSES_LIMIT)
            ->get()
            ->map($this->withOutputEnd(...))
            ->map($this->withoutSequences(...))
            ->map(static fn (ProcessResource $process): ProcessResource => $process->withLastLines(self::LINES_LIMIT))
            ->values()
            ->all();
    }

    /**
     * The process as it stands now, with the last lines it printed.
     */
    private function observationOf(Process $process, int $linesLimit = self::LINES_LIMIT): ProcessObservation
    {
        return $this->seenAs($process, $this->withOutputEnd($process))->withLastLines($linesLimit);
    }

    /**
     * The process as it stands now, with all it printed.
     */
    private function observationWithOutput(Process $process): ProcessObservation
    {
        return $this->seenAs($process, $this->withOutput($process));
    }

    /**
     * The process in this form, with its place in the line, what runs before it, the name of who stopped it and how far
     * its output says it is.
     */
    private function seenAs(Process $process, ProcessResource $resource): ProcessObservation
    {
        $queuePosition = $process->queuePosition();
        $stopperName = $process->stopper_actor_id->map($this->names->nameOf(...));

        return new ProcessObservation(
            $this->withoutSequences($resource),
            $process->tool_call_id,
            $queuePosition,
            $this->holdersBefore($queuePosition),
            $stopperName,
            $this->waits->reasonFor($process),
            $process->origin(),
            $this->percentageOf($resource),
        );
    }

    /**
     * How far a process that runs is with its work; none for one that ended or does not print that.
     *
     * @param  ProcessResource  $process
     * @return Option<int>
     */
    private function percentageOf(ProcessResource $process): Option
    {
        return $process->output
            ->filter(static fn (): bool => $process->status->is(ProcessStatus::Running))
            ->flatMap($this->progress->percentageOf(...));
    }

    /**
     * The process with its output as a person reads it, without what it printed for a progress bar.
     */
    private function withoutSequences(ProcessResource $process): ProcessResource
    {
        return $process->withOutput($process->output->map($this->progress->withoutSequences(...)));
    }

    /**
     * What runs while a process waits at the place in the line; nothing for one that left it.
     *
     * @param  int  $queuePosition
     * @return list<QueueSlotHolder>
     */
    private function holdersBefore(int $queuePosition): array
    {
        if ($queuePosition === 0) {
            return [];
        }

        return $this->slots->holders();
    }

    /**
     * The process with what it printed until now, when it still runs; a process that ended holds its output.
     */
    private function withOutput(Process $found): ProcessResource
    {
        $process = $found->asResource();

        if (self::isOutputSettled($process)) {
            return $process;
        }

        $launcher = $this->drivers->processLauncherFor($found->processDriver());

        return $process->withOutput($launcher->outputOf($found->machineActorId(), $process->id));
    }

    /**
     * The process with the end of what it printed: the end its row was read with once it ended, or the end of what it
     * printed until now while it runs.
     */
    private function withOutputEnd(Process $found): ProcessResource
    {
        $process = $found->asResource();

        if (self::isOutputSettled($process)) {
            return $process;
        }

        $launcher = $this->drivers->processLauncherFor($found->processDriver());
        $printed = $launcher->outputOf($found->machineActorId(), $process->id);
        $end = $printed->map(self::endOf(...));

        return $process->withOutput($end);
    }

    /**
     * Whether nothing more is to be read of what the process printed: it holds its output, or did not start yet.
     */
    private static function isOutputSettled(ProcessResource $process): bool
    {
        return $process->output->isDefined() || $process->status->is(ProcessStatus::Queued);
    }

    /**
     * The last characters of a process's output that a reader shows.
     */
    private static function endOf(string $printed): string
    {
        return mb_substr($printed, -Process::OUTPUT_END_CHARACTER_LIMIT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findByToolCall(string $runId, string $toolCallId): Option
    {
        return Process::query()->withToolCall($runId, $toolCallId)->option();
    }
}
