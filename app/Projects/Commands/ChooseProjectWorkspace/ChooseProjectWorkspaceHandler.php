<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChooseProjectWorkspace;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectService;

final readonly class ChooseProjectWorkspaceHandler implements CommandHandler
{
    public function __construct(private ProjectService $projects) {}

    public function handle(ChooseProjectWorkspaceCommand $command): void
    {
        $this->projects->choose($command->agentId, $command->projectId, $command->requestId);
    }
}
