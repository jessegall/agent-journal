<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;

/**
 * What a chat shows of a record a tool made or read: one line with its title, which opens it.
 */
final class RecordLine extends JournalDto
{
    /**
     * @param  RecordReference  $record
     * @param  string  $title
     * @param  class-string  $tool  the tool that made or read it
     * @param  string  $key  the key of the mark that draws the line
     */
    public function __construct(
        public readonly RecordReference $record,
        public readonly string $title,
        public readonly string $tool,
        public readonly string $key,
    ) {}
}
