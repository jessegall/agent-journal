<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;

/**
 * An answer given with the reply command was not written, as its writer had already replied to the message with it.
 */
final readonly class TaggedReplyDropped implements AddressedLineEvent, MessageEvent, MessageLineEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $writerId,
    ) {}
}
