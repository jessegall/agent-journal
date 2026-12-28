<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;

/**
 * An agent's turn ended with its reply, written as a message in the inbox the turn worked in.
 */
final readonly class TurnReplyWritten implements MessageEvent, MessageLineEvent
{
    /**
     * The agent whose turn it was.
     */
    public string $writerId;

    public function __construct(
        public string $inboxId,
        public RunOrigin $origin,
        public string $messageId,
    ) {
        $this->writerId = $origin->actorId;
    }
}
