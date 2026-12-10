<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestProjectExport;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\ProjectExportCatalogue;

/**
 * @deprecated
 */
final readonly class RequestProjectExportHandler implements CommandHandler
{
    public function __construct(private ProjectExportCatalogue $exports) {}

    /**
     * @throws ProjectFolderRefused
     */
    public function handle(RequestProjectExportCommand $command): void
    {
        $this->exports->request($command->exportId, $command->hostPath);
    }
}
