<?php

declare(strict_types=1);

namespace App\Setups\Commands\IssueSetupCommandLine;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
final readonly class IssueSetupCommandLineHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private SetupRunResolver $run,

    ) {}

    /**
     * @return Generator<int, IssueProjectExportAttemptCommand, mixed, RecordIdentity>
     */
    public function handle(IssueSetupCommandLineCommand $command): Generator
    {
        $run = $this->run->resolve();

        $run->assertRevision($command->revision);

        $attempt = yield from $this->childResult(new IssueProjectExportAttemptCommand($command->codeDigest));

        $run->waitOn($attempt->id);

        return $attempt;
    }
}
