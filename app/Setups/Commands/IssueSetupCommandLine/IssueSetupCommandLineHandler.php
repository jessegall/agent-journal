<?php

declare(strict_types=1);

namespace App\Setups\Commands\IssueSetupCommandLine;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Setups\Models\SetupRun;
use Generator;

#[AtomicChildren('The run waits on the folder request in the transaction that makes it.')]
final readonly class IssueSetupCommandLineHandler implements CommandHandler
{
    /**
     * @return Generator<int, IssueProjectExportAttemptCommand, string, string>
     */
    public function handle(IssueSetupCommandLineCommand $command): Generator
    {
        $run = SetupRun::findOfOwnerLocked($command->runId);
        $run->assertRevision($command->revision);

        $attemptId = yield new IssueProjectExportAttemptCommand($command->codeDigest, null);

        $run->waitOn($attemptId);

        return $attemptId;
    }
}
