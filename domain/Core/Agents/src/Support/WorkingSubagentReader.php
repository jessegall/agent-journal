<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\ModelQuery;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads which subagents an agent started itself are still at work: those that start, work or wait, and those that stopped
 * with work left, such as a blocked task. A subagent of a program itself is never among them.
 */
final readonly class WorkingSubagentReader
{
    /**
     * How many days after its last contact one whose work is over still counts as recent.
     */
    private const int RECENT_DAYS = 1;

    public function __construct(private SubagentProgressReader $progress, private OpenWorkReader $openWork) {}

    /**
     * Those at work, the oldest first.
     *
     * @param  string  $parentId
     * @return Collection<int, Agent>
     */
    public function atWorkFor(string $parentId): Collection
    {
        $children = self::childrenOf($parentId);
        $busyActorIds = $this->openWork->actorIdsWithOpenWork($children->clone()->textsOf('actor_id'));
        $atWorkIds = array_keys($this->progress->atWorkAmong($children));

        return $children->clone()->forActorIds($busyActorIds)->get()
            ->merge($children->clone()->whereKey($atWorkIds)->get())
            ->sortBy('id')
            ->values();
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
     * The subagents the agent gave work itself that still stand in the lists.
     *
     * @param  string  $parentId
     * @return ModelQuery<Agent>
     */
    private static function childrenOf(string $parentId): ModelQuery
    {
        return Agent::query()->startedBy($parentId)->withWork()->undismissed();
    }
}
