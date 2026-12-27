<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UnlinkProjectFolder;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Models\Project;

#[Handles(UnlinkProjectFolderCommand::class)]
final readonly class UnlinkProjectFolderHandler extends CommandHandler
{
    /**
     * Ends the link; the files on the machine stay.
     */
    public function handle(Project $project, ShownLinkData $shown): Project
    {
        $project->unlinkFolder($shown);

        return $project;
    }
}
