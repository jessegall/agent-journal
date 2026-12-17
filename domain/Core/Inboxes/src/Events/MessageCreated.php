<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use PhpOption\Option;

/**
 * A message was written in an inbox.
 */
final readonly class MessageCreated implements MessageEvent
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  int  $number
     * @param  string  $writerId
     * @param  Option<string>  $deliberateTargetId  the message it answers on purpose; none for a turn's reply or none
     * @param  Option<string>  $turnId  the turn the message ends; none for a message written on its own
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public int $number,
        public string $writerId,
        public Option $deliberateTargetId,
        public Option $turnId,
    ) {}
}
