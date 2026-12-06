<?php

declare(strict_types=1);

namespace App\Projects\Commands\IssueProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class IssueProjectExportAttemptHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<ProjectExportAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ProjectExportAttemptResolver $attempt,

    ) {}

    public function handle(IssueProjectExportAttemptCommand $command): string
    {
        foreach (array_values($this->attempt->openForActor()->many()->resolve()->all()) as $earlier) {
            $earlier->cancel();
        }

        return ProjectExportAttempt::create($command->dispatchedBy(), $command->codeDigest, $command->folderName)->id;
    }
}
