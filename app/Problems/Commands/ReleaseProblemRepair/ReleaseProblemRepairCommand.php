<?php

declare(strict_types=1);

namespace App\Problems\Commands\ReleaseProblemRepair;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Support\Command;

/**
 * Releases a queued repair whose claim was refused, with the safe reason, when that repair is still the one queued.
 * Run by the problem scan itself (internal, not exported).
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::EngineMaintenance)]
final readonly class ReleaseProblemRepairCommand extends Command
{
    public function __construct(
        public string $problemId,
        public string $intentKey,
        public string $reason,
    ) {}
}
