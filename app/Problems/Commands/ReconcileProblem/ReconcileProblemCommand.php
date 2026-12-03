<?php

declare(strict_types=1);

namespace App\Problems\Commands\ReconcileProblem;

use App\Bus\Attributes\Entry;
use App\Bus\Enums\CommandEntry;
use App\Problems\Data\ProblemSubject;
use App\Problems\Problem\ProblemScanContext;
use App\Support\Command;

/**
 * Brings one subject's occurrence in line with what its source sees in this scan: opens it, records a change, or
 * clears it. Run by the problem scan itself (internal, not exported).
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::EngineCleanup)]
final readonly class ReconcileProblemCommand extends Command
{
    public function __construct(
        public ProblemSubject $subject,
        public ProblemScanContext $scan,
    ) {}
}
