<?php

declare(strict_types=1);

namespace App\Shell\Commands\IssueEvidencePermit;

use App\Projects\Dtos\ProjectSelection;
use App\Actors\ActorReference;
use App\Actors\Contracts\ActorIdentity;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * A project owner lets one actor run one exact, fully known command line once, as an evidence-only sample.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(IssueEvidencePermitHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::ConfigureProcesses)]
final readonly class IssueEvidencePermitCommand extends ShellCommand
{
    public ActorReference $runner;

    public function __construct(
        public string $line,
        public string $workingFolder,
        ActorIdentity $runner,
        public ProjectSelection $projects,
        public int $byteCap = 104_857_600,
        public int $secondsCap = 600,
        public int $minutesValid = 60,
    ) {
        $this->runner = ActorReference::of($runner);
    }
}
