<?php

declare(strict_types=1);

namespace App\Projects\Commands\IssueProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Lock;

final readonly class IssueProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<ProjectExportAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProjectExportAttemptResolver $attempt,

    ) {}

    public function handle(IssueProjectExportAttemptCommand $command): ProjectExportAttempt
    {
        foreach ($this->attempt->openForActor()->many()->resolve() as $openAttempt) {
            $openAttempt->cancel();
        }

        return ProjectExportAttempt::create($command->actor(), $command->codeDigest, $command->folderName);
    }
}
