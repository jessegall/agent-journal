<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RequestProjectExport;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;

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
