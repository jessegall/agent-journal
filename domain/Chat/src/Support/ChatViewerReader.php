<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Reads who sees what an agent does in a chat.
 */
final readonly class ChatViewerReader
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The ids of the chat's members but the agent itself; none when the chat is gone.
     *
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @return list<string>
     */
    public function idsOf(string $inboxId, string $agentActorId): array
    {
        return $this->inboxes->find($inboxId, InboxFilters::all()->withMembers())
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->map(static fn (array $ids): array => array_values(array_diff($ids, [$agentActorId])))
            ->getOrElse([]);
    }
}
