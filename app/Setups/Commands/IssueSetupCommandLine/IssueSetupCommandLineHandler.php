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
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;

#[AtomicChildren('The run waits on the folder request in the transaction that makes it.')]
#[Scoped(SetupRun::class, [new IdScope(new EntryValue('command.runId'))])]
final readonly class IssueSetupCommandLineHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $setupRun
     */
    public function __construct(
        #[Locked]
        #[ResolvesAs(ModelResolver::ONE)]
        private SetupRunResolver $setupRun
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
