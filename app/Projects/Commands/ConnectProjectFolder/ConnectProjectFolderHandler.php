<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConnectProjectFolder;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Projects\Project\ProjectFolderService;

#[RunContext(CommandEntry::Application, 'connect the chosen folder')]
final readonly class ConnectProjectFolderHandler implements CommandHandler
{
    public function __construct(private ProjectFolderService $folders) {}

    public function handle(ConnectProjectFolderCommand $command): void
    {
        $this->folders->connect($command->exportId, $command->label);
    }
}
