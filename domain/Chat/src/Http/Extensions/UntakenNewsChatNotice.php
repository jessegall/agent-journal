<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Support\ViewerTimeZone;
use Domain\Chat\Contracts\ChatNoticeSource;
use Domain\Chat\Dto\ChatNotice;
use Domain\Chat\Support\KnownAgents;
use Domain\Chat\Support\KnownMembers;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\UntakenNews;
use Domain\Core\Agents\Events\AgentNewsEvent;
use Domain\Core\Agents\UntakenNewsStandings;
use Illuminate\Support\Collection;
use Override;

/**
 * Has a chat say that its user is needed once its agent takes none of its news.
 */
final readonly class UntakenNewsChatNotice implements ChatNoticeSource
{
    public function __construct(
        private AgentsApi $agents,
        private UntakenNewsStandings $standings,
        private KnownMembers $members,
        private ViewerTimeZone $zone,
        private KnownAgents $known,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noticeOf(string $inboxId, string $agentActorId): Option
    {
        return Option::fromArraysValue($this->standingsOf([$agentActorId]), $agentActorId)->map($this->noticeWith(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingAmong(array $members): array
    {
        $chats = new Collection($members);
        $stuck = $this->standingsOf($chats->flatten()->unique()->values()->all());

        return $chats
            ->filter(static fn (array $actorIds): bool => array_intersect($actorIds, $stuck->keys()->all()) !== [])
            ->keys()
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadEventsOf(array $inboxIds): array
    {
        $members = new Collection($this->members->ofInboxes($inboxIds));
        $actorIds = $members->flatten()->unique()->values()->all();
        $agentActorIds = $this->known->among($actorIds)->keys()->values()->all();

        $records = array_map(RecordReference::toActor(...), $agentActorIds);

        return DataResolver::broadcastNamesAt([AgentNewsEvent::class], $records);
    }

    /**
     * The news the agents among the actors are shown to take none of, by their actors.
     *
     * @param  list<string>  $actorIds
     * @return Collection<string, UntakenNews>
     */
    private function standingsOf(array $actorIds): Collection
    {
        $untaken = $this->known->among($actorIds)
            ->filter(static fn (AgentContract $agent): bool => $agent->isNewsUntaken)
            ->keys()
            ->values()
            ->all();

        if ($untaken === []) {
            return new Collection();
        }

        return $this->agents->findMany(AgentFilters::forActors($untaken), $this->standings);
    }

    /**
     * The line that says how many notices wait, and since when.
     */
    private function noticeWith(UntakenNews $news): ChatNotice
    {
        $since = $this->zone->timeOf($news->since)->format('H:i');

        return new ChatNotice(trans_choice('chat.untaken_news.notice', $news->count, ['since' => $since]));
    }
}
