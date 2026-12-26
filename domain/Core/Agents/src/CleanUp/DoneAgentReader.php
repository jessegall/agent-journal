<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\OpenWorkReader;
use Domain\Core\Agents\Support\WorkProgressReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads which child agents nobody needs any more: each reported a while ago, its agent read the report, and nothing of
 * it is left to do. A child agent of a program itself leaves nothing behind and is never among them.
 */
final readonly class DoneAgentReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private OpenWorkReader $openWork,
        private WorkProgressReader $progress,
    ) {}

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
