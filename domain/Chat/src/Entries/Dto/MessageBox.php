<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\MessageContract;

/**
 * What one box of messages between agents holds.
 */
final class MessageBox extends JournalDto
{
    /**
     * @param  MessageContract  $newest
     * @param  Option<MessageContract>  $previous  the message before the newest, also one of an earlier box
     * @param  int  $count
     * @param  list<string>  $memberIds  the agents that write in it
     * @param  bool  $isLast  whether no later box of the same agents stands in the chat
     */
    public function __construct(
        public readonly MessageContract $newest,
        public readonly Option $previous,
        public readonly int $count,
        public readonly array $memberIds,
        public readonly bool $isLast,
    ) {}
}
