<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Reads which agents need none of their files any more: those that are deleted or cleaned up, and those whose chats a user
 * deleted. Any other agent needs them, however long it does nothing.
 */
final readonly class FinishedAgentReader
{
    /**
     * How many agents are looked up at once.
     */
    private const int READ_AT_ONCE = 200;

    public function __construct(private InboxesApi $inboxes, private DriverRunStore $runs) {}

    /**
     * Those of the actors that need their files no more.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function finishedAmong(array $actorIds): array
    {
        $parts = array_map($this->finishedIn(...), array_chunk($actorIds, self::READ_AT_ONCE));

        return array_merge(...$parts);
    }

    /**
     * Those of the actors of the part that need their files no more.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function finishedIn(array $actorIds): array
    {
        $retainedActorIds = Agent::query()->forActorIds($actorIds)->retained()->textsOf('actor_id');

        return [
            ...array_values(array_diff($actorIds, $retainedActorIds)),
            ...$this->withoutChatsAmong($retainedActorIds),
        ];
    }

    /**
     * Those of the actors that are in no chat any more, as the one their last run was about is deleted.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function withoutChatsAmong(array $actorIds): array
    {
        $lastInboxIds = $this->lastInboxIdsOf($actorIds);
        $existing = $this->inboxes->findMany(InboxFilters::all()->only(array_values($lastInboxIds)))->keys()->all();
        $leftActorIds = array_keys(array_diff($lastInboxIds, $existing));

        return Agent::query()->forActorIds($leftActorIds)->get()
            ->reject(fn (Agent $agent): bool => $this->inboxes->exists(InboxFilters::forActor($agent->asResource())))
            ->map(static fn (Agent $agent): string => $agent->actor_id)
            ->values()
            ->all();
    }

    /**
     * The inbox the last run of each actor was about, by actor; one whose run was about something else is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    private function lastInboxIdsOf(array $actorIds): array
    {
        $inboxIds = [];

        foreach ($this->runs->findMany(DriverRunFilters::newestOfActors($actorIds)) as $run) {
            foreach (InboxSubject::inboxIdOf($run->subject) as $inboxId) {
                $inboxIds[$run->actorId] = $inboxId;
            }
        }

        return $inboxIds;
    }
}
