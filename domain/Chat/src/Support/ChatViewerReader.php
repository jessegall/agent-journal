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
        return $this->inboxes->findById($inboxId)
            ->map(static fn (InboxContract $inbox): array => self::idsIn($inbox, $agentActorId))
            ->getOrElse([]);
    }

    /**
     * The ids of the members of the inbox but the agent itself.
     *
     * @param  InboxContract  $inbox  read with its members
     * @param  string  $agentActorId
     * @return list<string>
     */
    public static function idsIn(InboxContract $inbox, string $agentActorId): array
    {
        return array_values(array_diff($inbox->memberActorIds(), [$agentActorId]));
    }
}
