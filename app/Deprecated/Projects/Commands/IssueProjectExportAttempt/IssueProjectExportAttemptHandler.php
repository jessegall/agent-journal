<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\IssueProjectExportAttempt;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;

/**
 * Issues a new export request of the actor, cancelling the requests it still has open.
 *
 * @deprecated
 */
#[Atomic]
final readonly class IssueProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>  $attempts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private ProjectExportAttemptResolver $attempts,

    ) {}

    /**
     * @return Generator<int, CancelProjectExportAttemptCommand, mixed, ProjectExportAttempt>
     */
    public function handle(IssueProjectExportAttemptCommand $command): Generator
    {
        foreach ($this->attempts->openBatch()->resolve() as $openAttempt) {
            yield new CancelProjectExportAttemptCommand($openAttempt->id);
        }

        return ProjectExportAttempt::create($command->actor(), $command->codeDigest, $command->folderName);
    }
}
