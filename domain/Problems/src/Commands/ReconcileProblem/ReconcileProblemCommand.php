<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ReconcileProblem;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\ProblemCommand;
use Domain\Problems\Support\ProblemScanContext;

/**
 * Brings one subject's occurrence in line with what its source sees in this scan: opens it, records a change, or
 * clears it. Run by the problem scan itself (internal, not exported).
 *
 * @extends ProblemCommand<null>
 */
#[HandledBy(ReconcileProblemHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup, 'problem scan')]
final readonly class ReconcileProblemCommand extends ProblemCommand
{
    public function __construct(
        public ProblemSubject $subject,
        public ProblemScanContext $scan,
    ) {}
}
