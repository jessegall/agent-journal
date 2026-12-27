<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\ProcessProgress;
use App\Engine\Shell\Dto\QueueSlotHolder;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Progress\ProcessProgressReader;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Support\Collection;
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
        private ProcessMachineResolver $machines,
        private ProcessStartReader $starts,
        private ProcessQueue $queue,
        private QueueSlotReader $slots,
        private MemoryWaits $waits,
        private ProcessProgressReader $progress,
        private ProcessMemoryReader $memory,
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
            $ends[] = $this->observationWithOutput($process)->withOutputEnd();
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
            ->map($this->observationOf(...))
            ->map(static fn (ProcessObservation $observation): ProcessResource => $observation->process)
            ->values()
            ->all();
    }

    /**
     * The process as it stands now, with the last lines it printed.
     */
    private function observationOf(Process $process, int $linesLimit = self::LINES_LIMIT): ProcessObservation
    {
        return $this->observationWithOutput($process)->withOutputEnd()->withLastLines($linesLimit);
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
        $memories = $this->memory->memoriesOf(new Collection([$process]));

        return new ProcessObservation(
            $this->withoutSequences($resource),
            $process->tool_call_id,
            $queuePosition,
            $this->holdersBefore($queuePosition),
            $stopperName,
            $this->waits->reasonFor($process),
            $process->origin(),
            $this->progressOfOutput($resource),
            $process->laneBeside($this->queue->shortSlotHolderIds()),
            Option::fromArraysValue($memories, $process->id),
        );
    }

    /**
     * How far the output of the process says it is; none for a server, which has no end.
     *
     * @param  ProcessResource  $process
     * @return Option<ProcessProgress>
     */
    private function progressOfOutput(ProcessResource $process): Option
    {
        return $process->output
            ->filter(static fn (): bool => $process->type->isNot(ProcessType::Server))
            ->flatMap($this->progress->progressIn(...));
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

        return $process->withOutput($this->machines->at($found->location())->output());
    }

    /**
     * Whether nothing more is to be read of what the process printed: it holds its output, or did not start yet.
     */
    private static function isOutputSettled(ProcessResource $process): bool
    {
        return $process->output->isDefined() || $process->status->is(ProcessStatus::Queued);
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
