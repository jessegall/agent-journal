<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Reads who sees what an agent does in a chat.
 */
final readonly class ChatViewerReader
{
    public function __construct(private ChatInboxReader $inboxes) {}

    /**
     * The ids of the chat's members but the agent itself; none when the chat is gone.
     *
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @return list<string>
     */
    public function idsOf(string $inboxId, string $agentActorId): array
    {
        $memberIds = $this->inboxes->findById($inboxId)
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->getOrElse([]);

        return array_values(array_diff($memberIds, [$agentActorId]));
    }
}
