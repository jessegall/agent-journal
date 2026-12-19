<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Sessions\Dto\RunOrigin;

/**
 * An agent's turn ended with its reply, written as a message in the inbox the turn worked in.
 */
final readonly class TurnReplyWritten implements MessageEvent
{
    /**
     * @param  string  $inboxId
     * @param  RunOrigin  $origin
     * @param  string  $messageId
     */
    public function __construct(
        public string $inboxId,
        public RunOrigin $origin,
        public string $messageId,
    ) {}
}
