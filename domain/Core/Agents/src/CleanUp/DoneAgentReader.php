<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\OpenWorkReader;
use Domain\Core\Agents\Support\WorkProgressReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads which child agents nobody needs any more: each reported a while ago, its agent read the report, and nothing of
 * it is left to do. A child agent of a program itself leaves nothing behind and is never among them.
 */
#[ReadsWholeTable(
    'a clean-up every five minutes that looks over every assignment',
    ['agent_assignments', 'agents', 'messages'],
)]
final readonly class DoneAgentReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private OpenWorkReader $openWork,
        private WorkProgressReader $progress,
        private KnownFrameReader $frames,
        private DriverRunStore $runs,
    ) {}

    /**
     * The next assignments in the indexed order of agents still in the lists.
     *
     * @param  int  $after
     * @param  int  $limit
     * @return Collection<int, Agent>
     */
    public function nextBatch(int $after, int $limit): Collection
    {
        return Agent::query()->undismissed()->withWork()
            ->where('number', '>', $after)->oldest('number')->limit($limit)->get();
    }

    /**
     * The assignment inboxes with messages still unread by their selected readers.
     *
     * @param  array<string, string>  $readerIdsByInboxId
     * @return list<string>
     */
    public function unreadInboxes(array $readerIdsByInboxId): array
    {
        if ($readerIdsByInboxId === []) {
            return [];
        }

        $filters = MessageFilters::unreadByInboxReaders($readerIdsByInboxId);
        $messages = $this->inboxes->findMessages($filters, new MessageHeaders());

        return $messages->pluck('inboxId')->values()->all();
    }

    /**
     * At most so many of the child agents that wrote nothing and got nothing since the time, taken at random, so one
     * that has to stay never holds up the others.
     *
     * @param  CarbonInterface  $quietSince
     * @param  int  $limit
     * @return Collection<int, Agent>
     */
    public function quietSince(CarbonInterface $quietSince, int $limit): Collection
    {
        $assignments = AgentAssignment::query()
            ->forUndismissedChildren()
            ->withoutKeptChildren()
            ->reportedBefore($quietSince)
            ->sampled($limit)
            ->get()
            ->filter($this->isReportRead(...));

        $actorIds = $assignments->pluck('child_actor_id')->values()->all();
        $busyActorIds = $this->openWork->actorIdsWithOpenWork($actorIds);
        $freeActorIds = array_diff($actorIds, $busyActorIds);

        $children = Agent::query()->forActorIds(array_values($freeActorIds))->get();

        $progress = $this->progress->progressOf($children);

        return $children->filter(
            static fn (Agent $child): bool => isset($progress[$child->id]) && $progress[$child->id]->isFinished(),
        )->values();
    }

    /**
     * Which of the actors are child agents that reported and wrote nothing since the time, with no turn running and
     * nothing they wait for.
     *
     * @param  list<string>  $actorIds
     * @param  CarbonInterface  $quietSince
     * @return list<string>
     */
    public function restingAmong(array $actorIds, CarbonInterface $quietSince): array
    {
        $children = Agent::query()->forActorIds($actorIds)->get();

        $reported = AgentAssignment::query()
            ->forChildren($children->pluck('id')->values()->all())
            ->reportedBefore($quietSince)
            ->pluck('child_actor_id')
            ->values()
            ->all();

        if ($reported === []) {
            return [];
        }

        $waiting = $this->frames->holdersOf(WaitingState::class, $reported);
        $inTurn = $this->turnsOf($reported);

        return array_values(array_diff($reported, $waiting, $inTurn));
    }

    /**
     * Which of the actors have a turn running.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function turnsOf(array $actorIds): array
    {
        return $this->runs->findMany(DriverRunFilters::byActors($actorIds)->open()->inTurn())
            ->pluck('actorId')->unique()->values()->all();
    }

    /**
     * Whether the agent that gave the work read all its child agent wrote. One that is gone reads nothing any more.
     */
    private function isReportRead(AgentAssignment $work): bool
    {
        $filters = MessageFilters::inInbox($work->inbox_id);

        return Option::fromValue($work->parent)
            ->filterNot(static fn (Agent $parent): bool => $parent->is_dismissed)
            ->filter(fn (Agent $parent): bool => $this->inboxes->messageExists($filters->unreadBy($parent)))
            ->isEmpty();
    }
}
