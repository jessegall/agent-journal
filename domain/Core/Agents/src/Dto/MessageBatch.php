<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * Messages written out for an agent, with the version of each that the text holds.
 */
final class MessageBatch extends JournalDto
{
    /**
     * @param  string  $text
     * @param  array<string, int>  $versions  by the message's id, in the order of the text
     * @param  array<string, string>  $writerIds  the actor who wrote each, by the message's id
     */
    public function __construct(
        public readonly string $text,
        public readonly array $versions,
        public readonly array $writerIds,
    ) {}
}
