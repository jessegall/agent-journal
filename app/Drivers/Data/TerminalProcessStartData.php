<?php

declare(strict_types=1);

namespace App\Drivers\Data;

use App\Engine\Data\JournalData;

/**
 * A background process the waiter beside a terminal chat starts: its id, its command and the key it reports with.
 */
final class TerminalProcessStartData extends JournalData
{
    public function __construct(
        public readonly string $process,
        public readonly string $command,
        public readonly string $key,
    ) {}
}
