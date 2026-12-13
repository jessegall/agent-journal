<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\KeepProjectLinkFiles;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(KeepProjectLinkFilesCommand::class)]
final readonly class KeepProjectLinkFilesHandler extends CommandHandler
{
    /**
     * Keeps the files where they are and gives the project back.
     */
    public function handle(Project $project): Project
    {
        $project->keepLinkedFiles();

        return $project;
    }
}
