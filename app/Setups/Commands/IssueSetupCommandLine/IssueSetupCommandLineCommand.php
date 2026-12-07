<?php

declare(strict_types=1);

namespace App\Setups\Commands\IssueSetupCommandLine;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;
use App\Support\Data\RecordIdentity;

/**
 * The owner asks the step their run is at for a one-time command that reports a folder of their machine; the step
 * then waits on that report.
 *
 * @extends SetupCommand<RecordIdentity>
 */
#[HandledBy(IssueSetupCommandLineHandler::class)]
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class IssueSetupCommandLineCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
        public string $codeDigest,
    ) {}
}
