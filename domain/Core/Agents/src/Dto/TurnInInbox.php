<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * A turn of an agent in an inbox: its prompt and the messages that holds.
 */
final class TurnInInbox extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $prompt
     * @param  list<string>  $messageIds  oldest first; none for a turn about something else
     * @param  bool  $isAgain  whether no provider answered it before
     */
    public function __construct(
        public readonly string $actorId,
        public readonly string $inboxId,
        public readonly string $prompt,
        public readonly array $messageIds,
        public readonly bool $isAgain = false,
    ) {}

    /**
     * The first message the turn is about; none for one about something else.
     *
     * @return Option<string>
     */
    public function firstMessageId(): Option
    {
        return Option::fromValue(array_first($this->messageIds));
    }
}
