<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CancelProjectLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(CancelProjectLinkCommand::class)]
final readonly class CancelProjectLinkHandler extends CommandHandler
{
    /**
     * Drops the folder a link script reported; the project keeps the folder it had.
     */
    public function handle(Project $project): Project
    {
        $project->cancelLink();

        return $project;
    }
}
