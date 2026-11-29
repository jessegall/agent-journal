<?php

declare(strict_types=1);

namespace App\Projects\Commands\ImportProject;

use App\Bus\Contracts\CommandHandler;
use App\Projects\AnonymousImport;
use App\Projects\ProjectImportReservations;
use App\Projects\PublicRepositories;

/**
 * Checks the address is a public repository and reserves its anonymous import.
 */
final readonly class ImportProjectHandler implements CommandHandler
{
    public function __construct(
        private PublicRepositories $repositories,
        private ProjectImportReservations $reservations,
    ) {}

    public function handle(ImportProjectCommand $command): string
    {
        $repository = $this->repositories->publicUrl($command->repository);
        $owner = $command->dispatchedBy();

        return $this->reservations->reserve($owner, $command->requestKey, $repository, new AnonymousImport())->id;
    }
}
