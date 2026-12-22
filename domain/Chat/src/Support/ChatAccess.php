<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\CurrentActor;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Decides who may see a chat: its members alone. A conversation of agents alone has no user among them, and opens from
 * the chat of one of them.
 */
final readonly class ChatAccess
{
    public function __construct(private CurrentActor $current, private AgentsApi $agents, private InboxesApi $inboxes) {}

    /**
     * Whether the acting user may see a chat with these members.
     *
     * @param  list<string>  $memberIds
     * @return bool
     */
    public function isOpenTo(array $memberIds): bool
    {
        if (in_array($this->current->actor()->actorId(), $memberIds, true)) {
            return true;
        }

        return $this->agents->findMany(AgentFilters::forActors($memberIds))->count() === count($memberIds);
    }

    /**
     * Whether the acting user may change the chat: write in it, react, stop its agent or give it other settings.
     */
    public function mayWrite(string $inboxId): bool
    {
        return $this->inboxes->findMany(InboxFilters::writableBy($this->current->actor())->only($inboxId))->isNotEmpty();
    }
}
