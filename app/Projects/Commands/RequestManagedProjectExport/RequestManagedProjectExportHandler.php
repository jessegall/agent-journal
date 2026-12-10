<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestManagedProjectExport;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Data\ExportKey;
use App\Projects\Project\ProjectExportCatalogue;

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
