<?php

declare(strict_types=1);

namespace App\Drivers\Data;

use App\Engine\Data\JournalData;

/**
 * A process the waiter beside a terminal starts: its id, command, report key, whether its work runs elsewhere, and whether
 * it keeps the ordinary place among the programs of the user in place of giving way, as one that starts agents does.
 */
final class TerminalProcessStartData extends JournalData
{
    public function __construct(
        public readonly string $process,
        public readonly string $command,
        public readonly string $key,
        public readonly bool $isExternal = false,
        public readonly bool $keepsPlace = false,
    ) {}
}
