<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RequestManagedProjectExport;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Data\ExportKey;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Projects\Commands\RequestManagedProjectExport\RequestManagedProjectExportCommand;

/**
 * @deprecated
 */
final readonly class RequestManagedProjectExportHandler implements CommandHandler
{
    public function __construct(private ProjectExportCatalogue $exports) {}

    public function handle(RequestManagedProjectExportCommand $command): ExportKey
    {
        $exportId = $this->exports->freeIdFor($command->name);

        $this->exports->requestManaged($exportId);

        return ExportKey::of($exportId);
    }
}
