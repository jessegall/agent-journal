<?php

declare(strict_types=1);

namespace App\Problems\Commands\ReconcileProblem;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Problems\ProblemScanContext;
use App\Problems\Values\ProblemSubject;
use App\Support\Command;

/**
 * Brings one subject's occurrence in line with what its source sees in this scan: opens it, records a change, or
 * clears it. Run by the problem scan itself (internal, not exported).
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::EngineMaintenance)]
final readonly class ReconcileProblemCommand extends Command
{
    public function __construct(
        public ProblemSubject $subject,
        public ProblemScanContext $scan,
    ) {}
}
