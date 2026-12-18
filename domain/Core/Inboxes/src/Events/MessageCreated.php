<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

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
        public Option $deliberateTargetId = new None(),
        public Option $turnId = new None(),
    ) {}
}
