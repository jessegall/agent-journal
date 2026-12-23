<?php

declare(strict_types=1);

namespace Domain\Chat\Policies;

use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\JournalOwners;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Decides who may see a chat: its members, and the owner of the journal, who reads along until they take part. A
 * conversation of agents alone has no user among them, and opens from the chat of one of them.
 */
final readonly class ChatPolicy
{
    public function __construct(
        private CurrentActor $current,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private JournalOwners $owners,
    ) {}

    /**
     * Whether the acting user may see the chat.
     */
    public function view(string $chatId): bool
    {
        $memberIds = $this->inboxes->memberActorIds($chatId);
        $viewer = $this->current->actor();

        if ($memberIds === []) {
            return $this->inboxes->findById($chatId)->isDefined();
        }

        if (in_array($viewer->actorId(), $memberIds, true) || $this->owners->includes($viewer)) {
            return true;
        }

        return $this->agents->findMany(AgentFilters::forActors($memberIds))->count() === count($memberIds);
    }

    /**
     * Whether the acting user may change the chat: write in it, react, stop its agent or give it other settings.
     */
    public function write(string $chatId): bool
    {
        return $this->inboxes->findMany(InboxFilters::writableBy($this->current->actor())->only($chatId))->isNotEmpty();
    }
}
