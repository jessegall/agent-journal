<?php

declare(strict_types=1);

namespace App\Mcp\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One place the search tool found: the line that holds the words, and for a message of a chat which one it is.
 */
final class SearchToolMatch extends JournalDto
{
    /**
     * @param  string  $line
     * @param  Option<string>  $message  the id of the message; none for any other place
     * @param  Option<string>  $from  the name of its writer
     * @param  Option<string>  $at  when it was written
     */
    public function __construct(
        public readonly string $line,
        public readonly Option $message = new None(),
        public readonly Option $from = new None(),
        public readonly Option $at = new None(),
    ) {}

    /**
     * Whether it stands in a message of which the writer and the time are given too.
     */
    public function isInMessage(): bool
    {
        return $this->message->isDefined() && $this->from->isDefined() && $this->at->isDefined();
    }
}
