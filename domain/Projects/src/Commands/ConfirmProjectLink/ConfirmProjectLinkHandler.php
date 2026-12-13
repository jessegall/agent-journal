<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ConfirmProjectLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(ConfirmProjectLinkCommand::class)]
final readonly class ConfirmProjectLinkHandler extends CommandHandler
{
    /**
     * Links a project to the folder its link script reported, once the owner confirms it.
     */
    public function handle(Project $project): Project
    {
        $project->confirmLink();

        return $project;
    }
}
