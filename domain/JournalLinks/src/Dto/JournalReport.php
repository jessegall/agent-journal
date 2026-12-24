<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;

/**
 * What the other journal reports about itself at each contact: its name, the types of change it takes and how far
 * its changes are received here.
 */
final class JournalReport extends JournalDto
{
    /**
     * @param  string  $journalName
     * @param  list<string>  $knownTypes
     * @param  int  $receivedNumber
     */
    public function __construct(
        public readonly string $journalName,
        public readonly array $knownTypes,
        public readonly int $receivedNumber,
    ) {}
}
