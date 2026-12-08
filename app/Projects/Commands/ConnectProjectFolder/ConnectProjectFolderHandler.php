<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConnectProjectFolder;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectFolderService;

final readonly class ConnectProjectFolderHandler implements CommandHandler
{
    public function __construct(private ProjectFolderService $folders) {}

    public function handle(ConnectProjectFolderCommand $command): void
    {
        $this->folders->connect($command->exportId, $command->label);
    }
}
