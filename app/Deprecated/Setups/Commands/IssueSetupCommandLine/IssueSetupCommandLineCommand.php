<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\IssueSetupCommandLine;

use App\Deprecated\Setups\SetupCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * The owner asks the step their run is at for a one-time command that reports a folder of their machine; the step
 * then waits on that report.
 *
 * @extends SetupCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class IssueSetupCommandLineCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
        public string $codeDigest,
    ) {}
}
