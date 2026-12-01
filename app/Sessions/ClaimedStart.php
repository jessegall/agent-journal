<?php

declare(strict_types=1);

namespace App\Sessions;

/**
 * What a host needs to make a claimed start's process: its report key, the session, and the native conversation a
 * resume continues.
 */
final readonly class ClaimedStart
{
    public function __construct(
        public string $startKey,
        public string $sessionId,
        public string|null $conversationTarget,
        public bool $isConversationRequired,
    ) {}
}
