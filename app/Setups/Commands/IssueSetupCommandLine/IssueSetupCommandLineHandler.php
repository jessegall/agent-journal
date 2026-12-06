<?php

declare(strict_types=1);

namespace App\Setups\Commands\IssueSetupCommandLine;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;

#[AtomicChildren('The run waits on the folder request in the transaction that makes it.')]
final readonly class IssueSetupCommandLineHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<mixed> & RecordResolver<SetupRun>  $setupRun
     */
    public function __construct(
        #[Locked]
        #[Scoped([new IdScope(new EntryValue('command.runId'))])]
        private SetupRunResolver&RecordResolver $setupRun
    ) {}

    /**
     * @return Generator<int, IssueProjectExportAttemptCommand, string, string>
     */
    public function handle(IssueSetupCommandLineCommand $command): Generator
    {
        $run = $this->setupRun->resolve();
        $run->assertRevision($command->revision);

        $attemptId = (yield from Child::run(new IssueProjectExportAttemptCommand($command->codeDigest, null)))->get();

        $run->waitOn($attemptId);

        return $attemptId;
    }
}
