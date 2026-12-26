<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Events\Concerns\ChangesReading;

/**
 * A message became unread again for an actor.
 */
final readonly class MessageReaderRemoved implements ChoosesItsGroups, MessageCountEvent, MessageEvent
{
    use ChangesReading;

    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  string  $readerId
     * @param  bool  $isShown  whether the chat shows that the message was read
     * @param  bool  $isCounted  whether the reader sees how many messages are unread
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $readerId,
        public bool $isShown,
        public bool $isCounted,
    ) {}
}
