<?php

declare(strict_types=1);

namespace App\Projects\Commands\IssueProjectExportAttempt;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectExportAttempt;

final readonly class IssueProjectExportAttemptHandler implements CommandHandler
{
    public function handle(IssueProjectExportAttemptCommand $command): string
    {
        foreach (ProjectExportAttempt::waitingOfActor() as $earlier) {
            $earlier->cancel();
        }

        return ProjectExportAttempt::issue($command->dispatchedBy(), $command->codeDigest, $command->folderName)->id;
    }
}
