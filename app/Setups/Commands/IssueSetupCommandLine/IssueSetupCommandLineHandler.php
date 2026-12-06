<?php

declare(strict_types=1);

namespace App\Setups\Commands\IssueSetupCommandLine;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use Generator;

#[AtomicChildren('The run waits on the folder request in the transaction that makes it.')]
final readonly class IssueSetupCommandLineHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('runId'), Locked]
        private SetupRunResolver $run,

    ) {}

    /**
     * @return Generator<int, IssueProjectExportAttemptCommand, string, string>
     */
    public function handle(IssueSetupCommandLineCommand $command): Generator
    {
        $run = $this->run->resolve();
        $run->assertRevision($command->revision);

        $attemptId = (yield from Child::run(new IssueProjectExportAttemptCommand($command->codeDigest, null)))->get();

        $run->waitOn($attemptId);

        return $attemptId;
    }
}
