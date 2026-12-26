<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Contracts\MessageListEvent;

/**
 * A message was written in an inbox.
 */
final readonly class MessageCreated implements MessageCountEvent, MessageEvent, MessageListEvent
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  int  $number
     * @param  string  $writerId
     * @param  list<string>  $memberActorIds  the actors in the inbox, the writer among them
     * @param  Option<string>  $repliesToMessageId  the message it answers; none when it answers none
     * @param  Option<string>  $originalBody  the text at creation, including an empty body
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public int $number,
        public string $writerId,
        public array $memberActorIds,
        public Option $repliesToMessageId = new None(),
        public Option $originalBody = new None(),
    ) {}

    /**
     * The text at creation, or none for an event stored before it was recorded.
     *
     * @return Option<string>
     */
    public function bodyAtCreation(): Option
    {
        return Option::fromArraysValue(get_object_vars($this), 'originalBody')->getOrElse(new None());
    }
}
