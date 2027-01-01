<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\LinePlace;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\ProcessProgress;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Progress\ProcessProgressReader;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the shell commands agents ran.
 */
#[Scoped]
#[ReadsWholeTable('the finished and running processes of a subject, on a panel somebody opened', ['processes'])]
final readonly class ProcessReader implements Contracts\ProcessReader
{
    /**
     * The most processes listed at once, and the most lines shown of each.
     */
    private const int PROCESSES_LIMIT = 50;

    private const int LINES_LIMIT = 200;

    /**
     * What stands for the journal among the machines that run processes.
     */
    private const string OF_THE_JOURNAL = 'journal';

    public function __construct(
        private ActorNameReader $names,
        private ProcessMachineResolver $machines,
        private ProcessStartReader $starts,
        private ProcessQueue $queue,
        private QueueSlotReader $slots,
        private LineWaits $waits,
        private ProcessProgressReader $progress,
        private ProcessMemoryReader $memory,
        private AddedProcessSubjects $added,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function progressOf(ProcessResource $process): ProcessObservation
    {
        $found = Process::query()->withoutOutput()->whereKey($process->id)->firstOrFail();

        return $this->seenAs($found, $process);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function progressOfRecord(Process $process): ProcessObservation
    {
        return $this->seenAs($process, $process->asResource());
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
        $processes = Process::query()->withOutputEnd()->withMachineRuns()->findMany($processIds)->toBase();
        $resources = $processes->keyBy('id')->map($this->withOutput(...));
        $seen = $this->seenTogether($processes, $resources);

        return array_map(
            static fn (ProcessObservation $observation): ProcessObservation => $observation->withOutputEnd(),
            $seen,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportedStartsOf(array $processIds): array
    {
        if ($processIds === []) {
            return [];
        }

        $processes = Process::query()->whereKey($processIds)->select(['id', 'started_at', 'status'])->inPartsById();
        $starts = [];

        foreach ($processes as $process) {
            $starts[$process->id] = $process->started_at->isDefined() || ! $process->status->isPending();
        }

        return $starts;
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
    public function endedBetween(array $processIds, CarbonImmutable $after, CarbonImmutable $before): array
    {
        return Process::query()->whereKey($processIds)
            ->ended()
            ->whereBetween('updated_at', [$after, $before])
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runningInBackgroundOf(string $actorId): array
    {
        return Process::query()->forActor($actorId)
            ->inRuns()
            ->pendingInBackground()
            ->get()
            ->map
            ->asResource()
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runningInBackgroundOfAny(array $actorIds): array
    {
        return Process::query()->whereIn('actor_id', $actorIds)
            ->inRuns()
            ->pendingInBackground()
            ->oldest('id')
            ->get()
            ->map
            ->asResource()
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pendingOfAgents(): array
    {
        return Process::query()->inRuns()
            ->pendingInBackground()
            ->oldest('id')
            ->get()
            ->map
            ->asResource()
            ->values()
            ->all();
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
            ->withMachineRuns()
            ->newestFirst()
            ->limit(self::PROCESSES_LIMIT)
            ->get()
            ->toBase()
            ->map($this->shownEndOf(...))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function observationOf(Process $process, int $linesLimit = self::LINES_LIMIT): ProcessObservation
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
     * The process in this form, with all that is seen of it.
     */
    private function seenAs(Process $process, ProcessResource $resource): ProcessObservation
    {
        $resources = new Collection([$process->id => $resource]);

        return $this->seenTogether(new Collection([$process]), $resources)[0];
    }

    /**
     * The processes in these forms, each with its place in the line, what runs before it, the name of who stopped it and
     * how far its output says it is. What several of them share is read once.
     *
     * @param  Collection<int, Process>  $processes
     * @param  Collection<string, ProcessResource>  $resources  by the id of the process
     * @return list<ProcessObservation>
     */
    private function seenTogether(Collection $processes, Collection $resources): array
    {
        $queuedIds = $processes
            ->filter(static fn (Process $process): bool => $process->status->is(ProcessStatus::Queued))
            ->pluck('id')
            ->values()
            ->all();

        $positions = Process::queuePositions($queuedIds);

        $stopperIds = $processes
            ->flatMap(static fn (Process $process): array => [...$process->stopper_actor_id])
            ->unique()
            ->values()
            ->all();

        $stopperNames = $this->namesOfStoppers($stopperIds);

        $this->added->readMany($processes->pluck('id')->values()->all());

        $memories = $this->memory->memoriesOf($processes);
        $shortSlots = [];
        $holders = [];
        $seen = [];

        foreach ($processes as $process) {
            $host = $process->execution_host->getOrElse(self::OF_THE_JOURNAL);
            $queuePosition = Option::fromArraysValue($positions, $process->id)->getOrElse(0);

            $shortSlots[$host] ??= $this->queue->shortSlotHolderIds($process->execution_host);

            $waitsForSlot = $queuePosition > 0 && ! $process->isPlaced();

            if ($waitsForSlot) {
                $holders[$host] ??= $this->slots->holders($process->execution_host);
            }

            $slotHolders = $waitsForSlot ? $holders[$host] : [];
            $resource = $resources[$process->id];
            $place = LinePlace::of($process);

            $seen[] = new ProcessObservation(
                $this->withoutSequences($resource),
                $process->tool_call_id,
                $queuePosition,
                $slotHolders,
                stopperName: $process->stopper_actor_id->map(static fn (string $id): string => $stopperNames[$id]),
                waitReason: $this->waits->reasonFor($place),
                origin: $process->origin(),
                progress: $this->progressOfOutput($resource),
                lane: $process->laneBeside($shortSlots[$host]),
                memory: Option::fromArraysValue($memories, $process->id),
                waitSignal: $resource->output->flatMap($this->progress->waitIn(...)),
                lineWait: $this->waits->holdingUp($place),
            );
        }

        return $seen;
    }

    /**
     * The process as a list shows it: the last lines it printed until now, as a person reads them.
     */
    private function shownEndOf(Process $process): ProcessResource
    {
        return $this->withoutSequences($this->withOutput($process))
            ->withOutputEnd(Process::OUTPUT_END_CHARACTER_LIMIT)
            ->withLastLines(self::LINES_LIMIT);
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

    /**
     * The names of those who stopped the processes.
     *
     * @param  list<string>  $stopperIds
     * @return array<string, string>
     */
    private function namesOfStoppers(array $stopperIds): array
    {
        if ($stopperIds === []) {
            return [];
        }

        return $this->names->namesOrGone($stopperIds);
    }
}
