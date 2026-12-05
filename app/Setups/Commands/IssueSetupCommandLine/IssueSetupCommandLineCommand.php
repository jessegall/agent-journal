<?php

declare(strict_types=1);

namespace App\Setups\Commands\IssueSetupCommandLine;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Setups\Policies\SetupsPolicy;

/**
 * The owner asks the step their run is at for a one-time command that reports a folder of their machine; the step
 * then waits on that report.
 *
 * @extends Command<string>
 */
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class IssueSetupCommandLineCommand extends Command
{
    public function __construct(
        public string $runId,
        public int $revision,
        public string $codeDigest,
    ) {}
}
