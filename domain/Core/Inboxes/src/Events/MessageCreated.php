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
     * @param  Option<string>  $repliesToMessageId  the message it answers; none when it answers none
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public int $number,
        public string $writerId,
        public Option $repliesToMessageId = new None(),
    ) {}
}
