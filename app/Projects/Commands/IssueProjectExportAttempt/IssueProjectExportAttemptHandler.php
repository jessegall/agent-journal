<?php

declare(strict_types=1);

namespace App\Projects\Commands\IssueProjectExportAttempt;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Issues a new export request of the actor, cancelling the requests it still has open.
 */
#[Atomic]
final readonly class IssueProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>  $attempts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Scoped(ProjectExportAttemptResolver::OPEN_BATCH)]
        private ProjectExportAttemptResolver $attempts,

    ) {}

    /**
     * @return Generator<int, CancelProjectExportAttemptCommand, mixed, ProjectExportAttempt>
     */
    public function handle(IssueProjectExportAttemptCommand $command): Generator
    {
        foreach ($this->attempts->resolve() as $openAttempt) {
            yield new CancelProjectExportAttemptCommand($openAttempt->id);
        }

        return ProjectExportAttempt::create($command->actor(), $command->codeDigest, $command->folderName);
    }
}
