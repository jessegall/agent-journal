<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;

/**
 * One line a child agent wrote about a record it works on, with the words that name the record.
 */
final class StartedAgentLogLine extends JournalDto
{
    public function __construct(
        public readonly string $key,
        public readonly RecordReference $record,
        public readonly string $recordLabel,
        public readonly string $text,
        public readonly bool $isImportant,
        public readonly CarbonImmutable $writtenAt,
    ) {}
}
