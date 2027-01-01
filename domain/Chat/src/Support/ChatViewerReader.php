<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Illuminate\Container\Attributes\Scoped;

/**
 * Reads who sees what an agent does in a chat.
 */
#[Scoped]
final readonly class ChatViewerReader
{
    public function __construct(private ChatMemberCache $members) {}

    /**
     * The ids of the users who may have the chat open; none when the chat is gone or holds only agents.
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
