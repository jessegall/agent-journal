<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;

/**
 * What the script of one line holds: its number, where it leads, the program it may run and both keys of the journal.
 */
final class ScriptParts extends JournalDto
{
    public function __construct(
        public readonly string $number,
        public readonly MachineSite $site,
        public readonly SealedProgram $program,
        public readonly string $journalKeyDigest,
        public readonly string $orderKey,
    ) {}
}
