<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\IssueSetupCommandLine;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Setups\Commands\IssueSetupCommandLine\IssueSetupCommandLineCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class IssueSetupCommandLineHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SetupRunResolver $run,

    ) {}

    /**
     * @return Generator<int, IssueProjectExportAttemptCommand, mixed, RecordIdentity>
     */
    public function handle(IssueSetupCommandLineCommand $command): Generator
    {
        $run = $this->run->byId($command->runId)->resolve();

        $run->assertRevision($command->revision);

        $attempt = yield from $this->childResult(new IssueProjectExportAttemptCommand($command->codeDigest));

        $run->waitOn($attempt->id);

        return $attempt;
    }
}
