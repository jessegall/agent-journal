<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\IssueEvidencePermit;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\ActorIdentity;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A project owner lets one actor run one exact, fully known command line once, as an evidence-only sample.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class IssueEvidencePermitCommand extends ShellCommand
{
    public ActorReference $runner;

    public function __construct(
        public string $line,
        public string $workingFolder,
        ActorIdentity $runner,
        public string $projectSelectionKey,
        public int $byteCap = 104_857_600,
        public int $secondsCap = 600,
        public int $minutesValid = 60,
    ) {
        $this->runner = ActorReference::of($runner);
    }
}
