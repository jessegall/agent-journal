<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;
use Domain\Core\Inboxes\Contracts\MessageListEvent;

/**
 * A message was written in an inbox.
 */
final readonly class MessageCreated implements MessageCountEvent, MessageEvent, MessageLineEvent, MessageListEvent
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  int  $number
     * @param  string  $writerId
     * @param  list<string>  $memberActorIds  the actors in the inbox, the writer among them
     * @param  string  $originalBody  the text at creation, including an empty body
     * @param  Option<string>  $repliesToMessageId  the message it answers; none when it answers none
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public int $number,
        public string $writerId,
        public array $memberActorIds,
        public string $originalBody,
        public Option $repliesToMessageId = new None(),
    ) {}
}
