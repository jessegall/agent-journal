<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryImport;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Models\RepositoryImport;

#[Handles(UpdateRepositoryImportCommand::class)]
final readonly class UpdateRepositoryImportHandler extends CommandHandler
{
    /**
     * The import with its new status.
     */
    public function handle(RepositoryImport $import, UpdateRepositoryImportData $data): RepositoryImport
    {
        $import->updateWith($data);

        return $import;
    }
}
