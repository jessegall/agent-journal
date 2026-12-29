<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Inboxes\Contracts\MessageContract;

/**
 * The message between agents that one mark shows.
 */
final class MarkedMessage extends JournalDto
{
    /**
     * @param  MessageContract  $message
     * @param  list<string>  $memberIds  the agents that write in its inbox
     */
    public function __construct(
        public readonly MessageContract $message,
        public readonly array $memberIds,
    ) {}
}
