<?php

declare(strict_types=1);

namespace App\Projects\Commands\AskManagedProjectExport;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectExportCatalogue;

final readonly class AskManagedProjectExportHandler implements CommandHandler
{
    public function __construct(private ProjectExportCatalogue $exports) {}

    public function handle(AskManagedProjectExportCommand $command): string
    {
        $exportId = $this->exports->freeIdFor($command->name);
        $this->exports->askManaged($exportId);

        return $exportId;
    }
}
