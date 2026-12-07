<?php

declare(strict_types=1);

namespace App\Projects\Commands\IssueProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(ProjectExportAttempt::class, new PredicateScope('openBatch'))]

/**
 * Issues a new export request of the actor, cancelling the requests it still has open.
 */
final readonly class IssueProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>  $openAttempts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private ProjectExportAttemptResolver $openAttempts,

    ) {}

    public function handle(IssueProjectExportAttemptCommand $command): ProjectExportAttempt
    {
        foreach ($this->openAttempts->resolve() as $openAttempt) {
            $openAttempt->cancel();
        }

        return ProjectExportAttempt::create($command->actor(), $command->codeDigest, $command->folderName);
    }
}
