<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\ProcessProgress;
use App\Engine\Shell\MemoryWaits;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Http\Data\ProcessItemData;
use App\Http\Data\ProcessListData;
use App\Http\Requests\PanelListRequest;
use Closure;
use Illuminate\Support\Collection;

/**
 * Reads the processes agents started with their tool for it as one list: what runs, what waits in the order of the line
 * and what ended lately, a page at a time.
 */
final readonly class ProcessListReader
{
    /**
     * The most processes shown that run or wait.
     */
    private const int PENDING_LIMIT = 100;

    /**
     * How many processes that ended one page holds.
     */
    private const int PAGE_SIZE = 20;

    public function __construct(
        private ActorNameReader $names,
        private ProcessQueue $queue,
        private PanelListRequest $request,
        private MemoryWaits $waits,
        private ProcessReader $processes,
    ) {}

    /**
     * The list of the processes the query finds.
     *
     * @param  ModelQuery<Process>  $processes
     * @param  Closure(string): string  $addressOf  the address that opens the process with the id
     * @return ProcessListData
     */
    public function listOf(ModelQuery $processes, Closure $addressOf): ProcessListData
    {
        $endedLimit = self::PAGE_SIZE * $this->request->pageCountOf(ProcessListData::ENDED);
        $listed = $processes->startedByTool()->withoutOutput();

        $pending = $listed->clone()->pendingInBackground()->inTurnOrder()->limit(self::PENDING_LIMIT)->get();
        $ended = $listed->clone()->endedLastFirst()->limit($endedLimit + 1)->get();
        $shown = $pending->concat($ended->take($endedLimit));

        return ProcessListData::from([
            'items' => $this->itemsOf($shown, $addressOf),
            'slots' => $this->slots(),
            'hasOlder' => $ended->count() > $endedLimit,
            'emptyText' => __('core.process.empty'),
        ]);
    }

    /**
     * The processes as lines, with the names and the places in the line read for all of them at once.
     *
     * @param  Collection<int, Process>  $processes
     * @param  Closure(string): string  $addressOf
     * @return list<ProcessItemData>
     */
    private function itemsOf(Collection $processes, Closure $addressOf): array
    {
        $positions = array_fill_keys($processes->pluck('id')->all(), 0);
        $positions = [...$positions, ...Process::queuePositions()];
        $names = $this->namesIn($processes);
        $progress = $this->progressOf($processes);
        $items = [];

        foreach ($processes as $process) {
            $queuePosition = $positions[$process->id];
            $stopperName = $process->stopper_actor_id->map(static fn (string $id): string => $names[$id] ?? $id);

            $observation = new ProcessObservation(
                $process->asResource(),
                $process->tool_call_id,
                $queuePosition,
                stopperName: $stopperName,
                memoryReason: $this->waits->reasonFor($process),
                progress: Option::fromValue($progress[$process->id] ?? null),
            );

            $agentName = $names[$process->actor_id] ?? $process->actor_id;

            $items[] = ProcessItemData::ofObservation($observation, $agentName, $addressOf($process->id));
        }

        return $items;
    }

    /**
     * How far each process is or was with its work, by id; those that ended well or do not print it are left out.
     *
     * @param  Collection<int, Process>  $processes
     * @return array<string, ProcessProgress>
     */
    private function progressOf(Collection $processes): array
    {
        $endedWell = new Some(0);
        $followed = $processes->reject(static fn (Process $process): bool => $process->exit_code->isSameAs($endedWell));
        $progress = [];

        foreach ($this->processes->endsOf($followed->pluck('id')->all()) as $observation) {
            foreach ($observation->progress as $found) {
                $progress[$observation->process->id] = $found;
            }
        }

        return $progress;
    }

    /**
     * The names of the agents of the processes and of who stopped them, by actor id.
     *
     * @param  Collection<int, Process>  $processes
     * @return array<string, string>
     */
    private function namesIn(Collection $processes): array
    {
        $actorIds = [];

        foreach ($processes as $process) {
            $actorIds[] = $process->actor_id;

            foreach ($process->stopper_actor_id as $stopperId) {
                $actorIds[] = $stopperId;
            }
        }

        return $this->names->namesOf($actorIds);
    }

    /**
     * How many of the slots are used, over all agents.
     */
    private function slots(): string
    {
        return __('core.process.slots', [
            'used' => ProcessQueue::usedSlotCount(),
            'limit' => $this->queue->slotCount(),
        ]);
    }
}
