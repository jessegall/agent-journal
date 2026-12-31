<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\LinePlace;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\LineWaits;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessMemoryReader;
use App\Engine\Shell\ProcessQueue;
use App\Http\Data\ProcessItemData;
use App\Http\Data\ProcessListData;
use App\Http\Requests\PanelListRequest;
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
        private LineWaits $waits,
        private ProcessProgressReader $progress,
        private ProcessMemoryReader $memory,
    ) {}

    /**
     * The list of the processes the query finds, with the opened one also when it ended before the others shown.
     *
     * @param  ModelQuery<Process>  $processes
     * @param  Option<string>  $openedId  the process the address names
     * @return ProcessListData
     */
    public function listOf(ModelQuery $processes, Option $openedId = new None()): ProcessListData
    {
        $ended = $processes->clone()->startedByTool()->withoutOutput()->endedLastFirst();

        return $this->listFrom($processes, $ended, $openedId);
    }

    /**
     * The list of the processes of the subject and of the actors, which reads only the last ended ones of each.
     *
     * @param  string  $subject
     * @param  list<string>  $actorIds
     * @return ProcessListData
     */
    public function listOfSubject(string $subject, array $actorIds): ProcessListData
    {
        $ended = Process::query()->withoutOutput()
            ->endedLastOfEach($subject, $actorIds, $this->endedLimit() + 1)
            ->latest('updated_at')
            ->latest('id');

        return $this->listFrom(Process::query()->inRunsForOrOfActors($subject, $actorIds), $ended);
    }

    /**
     * How many processes that ended the pages asked for hold.
     */
    private function endedLimit(): int
    {
        return self::PAGE_SIZE * $this->request->pageCountOf(ProcessListData::ENDED);
    }

    /**
     * The list of those that run or wait, the last ended ones and the opened one.
     *
     * @param  ModelQuery<Process>  $processes
     * @param  ModelQuery<Process>  $lastEnded
     * @param  Option<string>  $openedId
     * @return ProcessListData
     */
    private function listFrom(
        ModelQuery $processes,
        ModelQuery $lastEnded,
        Option $openedId = new None(),
    ): ProcessListData {
        $endedLimit = $this->endedLimit();
        $listed = $processes->startedByTool()->withoutOutput();

        $pending = $listed->clone()
            ->withMachineRuns()
            ->pendingInBackground()
            ->inTurnOrder()
            ->limit(self::PENDING_LIMIT)
            ->get();

        $ended = $lastEnded->limit($endedLimit + 1)->get();
        $shown = $pending->concat($ended->take($endedLimit));
        $missing = $openedId->filterNot($shown->contains('id', ?));

        foreach ($missing as $id) {
            $shown = $shown->concat($listed->clone()->withMachineRuns()->whereKey($id)->get());
        }

        $shortSlotHolderIds = $this->queue->shortSlotHolderIds();

        return ProcessListData::from([
            'items' => $this->itemsOf($shown, $shortSlotHolderIds),
            'slots' => $this->slots($shortSlotHolderIds),
            'hasOlder' => $ended->count() > $endedLimit,
            'emptyText' => __('core.process.empty'),
            'openedId' => $openedId,
        ]);
    }

    /**
     * The processes as rows, with the names, the places in the line and the lanes read for all of them at once.
     *
     * @param  Collection<int, Process>  $processes
     * @param  list<string>  $shortSlotHolderIds
     * @return list<ProcessItemData>
     */
    private function itemsOf(Collection $processes, array $shortSlotHolderIds): array
    {
        $ids = $processes->pluck('id')->values()->all();
        $positions = [...array_fill_keys($ids, 0), ...Process::queuePositions($ids)];
        $names = $this->namesIn($processes);
        $progress = $this->progress->progressOf($processes);
        $memories = $this->memory->memoriesOf($processes);
        $items = [];

        foreach ($processes as $process) {
            $queuePosition = $positions[$process->id];
            $stopperName = $process->stopper_actor_id->map(static fn (string $id): string => $names[$id]);

            $place = LinePlace::of($process);

            $observation = new ProcessObservation(
                $process->asResource(),
                $process->tool_call_id,
                $queuePosition,
                stopperName: $stopperName,
                waitReason: $this->waits->reasonFor($place),
                progress: Option::fromValue($progress[$process->id] ?? null),
                lane: $process->laneBeside($shortSlotHolderIds),
                memory: Option::fromArraysValue($memories, $process->id),
                isShortOfMemory: $this->waits->isShortOfMemory($place),
                lineWait: $this->waits->holdingUp($place),
            );

            $agentName = $names[$process->actor_id];

            $items[] = ProcessItemData::ofObservation($observation, $agentName);
        }

        return $items;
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

        return $this->names->namesOrGone($actorIds);
    }

    /**
     * How many slots of each lane are used, over all agents.
     *
     * @param  list<string>  $shortSlotHolderIds
     * @return string
     */
    private function slots(array $shortSlotHolderIds): string
    {
        return __('core.process.slots', [
            'used' => $this->queue->usedSlotCount(shortSlotHolderIds: new Some($shortSlotHolderIds)),
            'limit' => $this->queue->slotCount(),
            'short' => count($shortSlotHolderIds),
            'shortLimit' => $this->queue->shortSlotCount(),
        ]);
    }
}
