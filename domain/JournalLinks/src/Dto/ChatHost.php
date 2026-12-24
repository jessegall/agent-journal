<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;

/**
 * Who a chat with another journal is for here, and everyone here who is in it from the start.
 */
final class ChatHost extends JournalDto
{
    /**
     * @param  Actor  $owner
     * @param  list<Actor>  $members
     */
    public function __construct(
        public readonly Actor $owner,
        public readonly array $members,
    ) {}
}
