<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\ActorIds;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;

/**
 * Reads which agents of this journal take part in an inbox.
 */
final readonly class InboxAgentReader
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The actors of the agents in the inbox.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function actorIdsIn(string $inboxId): array
    {
        return Agent::query()
            ->forActorIds($this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds()))
            ->oldest('id')
            ->pluck('actor_id')
            ->values()
            ->all();
    }
}
