<?php

declare(strict_types=1);

namespace App\Problems\Commands\FixProblem;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Support\Command;

/**
 * Claims one queued repair by its key and places its signed upgrade, after checking the fingerprint, the owner's
 * choices and the idle host again. Run by the problem scan itself (internal, not exported).
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::EngineMaintenance)]
final readonly class FixProblemCommand extends Command
{
    public function __construct(
        public string $problemId,
        public string $intentKey,
    ) {}
}
