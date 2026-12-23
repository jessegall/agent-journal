<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;

/**
 * What the other journal says about itself each time it is heard: its name, the kinds of change it knows and how far
 * its changes are received here.
 */
final class HeardJournal extends JournalDto
{
    /**
     * @param  string  $journalName
     * @param  list<string>  $knownKinds
     * @param  int  $receivedNumber
     */
    public function __construct(
        public readonly string $journalName,
        public readonly array $knownKinds,
        public readonly int $receivedNumber,
    ) {}
}
