<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Models\Message;

/**
 * The turn an actor ends with its words: the newest message it was given, and the turn itself when the driver names it.
 */
final class ReplyTurn extends JournalDto
{
    /**
     * @param  Actor  $actor
     * @param  Option<Message>  $given
     * @param  Option<TurnReply>  $reply
     */
    public function __construct(
        public readonly Actor $actor,
        public readonly Option $given = new None(),
        public readonly Option $reply = new None(),
    ) {}

    /**
     * Whether the actor replied to the message before this turn: it has a reply, and the turn was not given the message.
     */
    public function isSettled(Message $message): bool
    {
        return $message->hasRepliesBy($this->actor) && ! $this->holds($message);
    }

    /**
     * Whether the turn was given the message.
     */
    private function holds(Message $message): bool
    {
        foreach ($this->reply as $reply) {
            return $message->hasReceiptsShownIn($this->actor, $reply->presentation());
        }

        return $this->given->filter($message->is(...))->isDefined();
    }
}
