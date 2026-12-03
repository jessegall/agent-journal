<?php

declare(strict_types=1);

namespace App\Projects\Commands\AskProjectExport;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\ProjectExportCatalogue;

final readonly class AskProjectExportHandler implements CommandHandler
{
    public function __construct(private ProjectExportCatalogue $exports) {}

    /**
     * @throws ProjectFolderRefused
     */
    public function handle(AskProjectExportCommand $command): void
    {
        $this->exports->ask($command->exportId, $command->hostPath);
    }
}
