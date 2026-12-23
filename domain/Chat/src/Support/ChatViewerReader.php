<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

/**
 * Reads who sees what an agent does in a chat.
 */
final readonly class ChatViewerReader
{
    public function __construct(private ChatMemberCache $members) {}

    /**
     * The ids of the chat's members but the agent itself; none when the chat is gone.
     *
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @return list<string>
     */
    public function idsOf(string $inboxId, string $agentActorId): array
    {
        $others = array_diff($this->members->idsOf($inboxId), [$agentActorId]);

        return array_values($others);
    }
}
