<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefuseImportCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Jobs\WriteImportOutcome;
use Domain\Integrations\Models\RepositoryImport;
use Generator;

#[Handles(RefuseImportCheckCommand::class)]
final readonly class RefuseImportCheckHandler extends CommandHandler
{
    /**
     * The import with why it was refused; one that is no longer being checked stays as it is.
     *
     * @param  RefuseImportCheckCommand  $command
     * @param  RepositoryImport  $import
     * @return Generator<int, WriteImportOutcome, mixed, RepositoryImport>
     */
    public function handle(RefuseImportCheckCommand $command, RepositoryImport $import): Generator
    {
        if ($import->check_status->is(ImportCheck::Checking)) {
            $import->refuseCheck($command->reason);

            yield new WriteImportOutcome($import->id);
        }

        return $import;
    }
}
