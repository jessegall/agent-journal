<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Contracts\OpenWorkSource;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads which subagents nobody needs any more: each reported a while ago, its agent read the report, and nothing of it is
 * left to do. A subagent of a program itself leaves nothing behind and is never among them.
 */
final readonly class DoneSubagentReader
{
    /**
     * How many subagents one look takes, as each can cost a look in its copy of the project.
     */
    private const int LIMIT = 10;

    public function __construct(
        private Journal $journal,
        private InboxesApi $inboxes,
        private SubagentProgressReader $progress,
    ) {}

    /**
     * Some of the subagents that wrote nothing and got nothing since the time, taken at random, so one that has to stay
     * never holds up the others.
     *
     * @param  CarbonInterface  $quietSince
     * @return Collection<int, Agent>
     */
    public function quietSince(CarbonInterface $quietSince): Collection
    {
        $assignments = AgentAssignment::query()
            ->forUndismissedChildren()
            ->withoutKeptChildren()
            ->reportedBefore($quietSince)
            ->inRandomOrder()
            ->limit(self::LIMIT)
            ->with('parent')
            ->get()
            ->filter($this->isReportRead(...));

        $busyActorIds = $this->actorIdsWithOpenWork($assignments->pluck('child_actor_id')->values()->all());

        $children = new Collection($assignments->pluck('child')->values()->all())
            ->whereNotIn('actor_id', $busyActorIds)
            ->values();

        $progress = $this->progress->progressOf($children);

        return $children->filter(
            static fn (Agent $child): bool => Option::fromArraysValue($progress, $child->id)
                ->filter(static fn (SubagentProgress $found): bool => $found->isFinished())
                ->isDefined(),
        )->values();
    }

    /**
     * Whether the agent that gave the work read all its subagent wrote. One that is gone reads nothing any more.
     */
    private function isReportRead(AgentAssignment $work): bool
    {
        $messages = MessageFilters::inInbox($work->inbox_id);

        return Option::fromValue($work->parent)
            ->filterNot(static fn (Agent $parent): bool => $parent->is_dismissed)
            ->filter(fn (Agent $parent): bool => $this->inboxes->messageExists($messages->unreadBy($parent)))
            ->isEmpty();
    }

    /**
     * Which of the actors still have work in any domain.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function actorIdsWithOpenWork(array $actorIds): array
    {
        $ids = [];

        foreach ($this->journal->extensions()->implementing(OpenWorkSource::class)->make() as $source) {
            $ids = [...$ids, ...$source->actorIdsWithOpenWork($actorIds)];
        }

        return $ids;
    }
}
