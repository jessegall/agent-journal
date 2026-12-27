<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\KeepLinkedFiles;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Models\Project;

#[Handles(KeepLinkedFilesCommand::class)]
final readonly class KeepLinkedFilesHandler extends CommandHandler
{
    /**
     * Keeps the files where they are.
     */
    public function handle(Project $project, ShownLinkData $shown): Project
    {
        $project->keepLinkedFiles($shown);

        return $project;
    }
}
