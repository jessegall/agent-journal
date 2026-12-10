<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Carbon\CarbonImmutable;

/**
 * What the chat list shows of one agent beside its status: the viewer's chat with it, how many of its messages the
 * viewer has not read, when its chat with the viewer last moved, and whether a question of it waits for the viewer.
 *
 * @deprecated
 */
final readonly class AgentChatSummary
{
    /**
     * @param  string|null  $inboxId  The viewer's chat with the agent by its inbox; none before they have one.
     * @param  CarbonImmutable|null  $lastActiveAt  The newest entry of its chat with the viewer; none while that chat
     *                                              holds nothing.
     */
    public function __construct(
        public string|null $inboxId,
        public int $unreadCount,
        public CarbonImmutable|null $lastActiveAt,
        public bool $waitsOnYou,
        public string|null $chatName = null,
    ) {}
}
