<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads which child agents an agent started itself are still at work: those that start, work or wait, and those that
 * stopped with work left, such as a blocked task. A child agent of a program itself is never among them.
 */
#[ReadsWholeTable(
    'the plan starts at the children of one agent; only an empty database reads all messages',
    ['agent_assignments', 'messages'],
)]
final readonly class BusyAgentReader
{
    /**
     * How many days after its last contact one whose work is over still counts as recent.
     */
    private const int RECENT_DAYS = 1;

    private const int BATCH_SIZE = 100;

    public function __construct(private WorkProgressReader $progress, private OpenWorkReader $openWork) {}

    /**
     * Those at work, the oldest first.
     *
     * @param  string  $parentId
     * @return Collection<int, Agent>
     */
    public function atWorkFor(string $parentId): Collection
    {
        $children = self::childrenOf($parentId);
        $actorIds = $children->clone()->textsOf('actor_id');

        if ($actorIds === []) {
            return new Collection();
        }

        $busyActorIds = $this->openWork->actorIdsWithOpenWork($actorIds);
        $atWorkIds = array_keys($this->progress->atWorkAmong($children, new Some($actorIds)));

        return $children->where(static fn (Builder $busy): Builder => $busy
            ->whereIn('actor_id', $busyActorIds)->orWhereIn('id', $atWorkIds))
            ->oldest('id')->get();
    }

    /**
     * Those of the agents that gave a child agent work that still stands in the lists, read together.
     *
     * @param  list<string>  $agentIds
     * @return list<string>
     */
    public function parentsAmong(array $agentIds): array
    {
        if ($agentIds === []) {
            return [];
        }

        $parents = [];
        $children = Agent::query()->whereIn('parent_id', $agentIds)->withWork()->undismissed();

        $offset = 0;

        do {
            $batch = $children->clone()->orderBy('parent_id')->orderBy('id')
                ->offset($offset)->limit(self::BATCH_SIZE)->get(['id', 'actor_id', 'parent_id']);
            $offset += $batch->count();

            if ($batch->isEmpty()) {
                break;
            }

            $actorIds = $batch->map(static fn (Agent $child): string => $child->actor_id)->values()->all();
            $open = $this->openWork->actorIdsWithOpenWork($actorIds);
            $selected = Agent::query()->whereKey($batch->modelKeys());
            $working = array_keys($this->progress->atWorkAmong($selected, new Some($actorIds)));

            foreach ($batch as $child) {
                if (in_array($child->actor_id, $open, true) || in_array($child->id, $working, true)) {
                    $parents[$child->parent_id->get()] = true;
                }
            }
        } while ($batch->count() === self::BATCH_SIZE);

        return array_keys($parents);
    }

    /**
     * Those that wrote lately and are not among the ones at work, the oldest first.
     *
     * @param  string  $parentId
     * @param  Collection<int, Agent>  $atWork
     * @return Collection<int, Agent>
     */
    public function recentlyDoneFor(string $parentId, Collection $atWork): Collection
    {
        return self::childrenOf($parentId)
            ->wroteSince(CarbonImmutable::now()->subDays(self::RECENT_DAYS))
            ->whereKeyNot($atWork->modelKeys())
            ->oldest('id')
            ->get();
    }

    /**
     * The child agents the agent gave work itself that still stand in the lists.
     *
     * @param  string  $parentId
     * @return ModelQuery<Agent>
     */
    private static function childrenOf(string $parentId): ModelQuery
    {
        return Agent::query()->startedBy($parentId)->withWork()->undismissed();
    }
}
