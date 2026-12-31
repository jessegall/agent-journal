<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A message was removed.
 */
use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\MessageContentEvent;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;
use Domain\Core\Inboxes\Contracts\MessageListEvent;

final readonly class MessageDeleted implements AddressedLineEvent, MessageContentEvent, MessageCountEvent, MessageEvent, MessageLineEvent, MessageListEvent, UploadEvent
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  list<string>  $memberActorIds  the actors in the inbox
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public array $memberActorIds,
    ) {}
}
