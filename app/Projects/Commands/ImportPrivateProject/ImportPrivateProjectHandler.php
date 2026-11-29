<?php

declare(strict_types=1);

namespace App\Projects\Commands\ImportPrivateProject;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\ImportAccounts;
use App\Projects\ProjectImportReservations;

/**
 * Binds the import to the owner's account and its approved instance before anything else, then reserves it like any
 * import; the same key with another account, address or way in is refused.
 */
final readonly class ImportPrivateProjectHandler implements CommandHandler
{
    public function __construct(private ImportAccounts $accounts, private ProjectImportReservations $reservations) {}

    public function handle(ImportPrivateProjectCommand $command): string
    {
        $owner = $command->dispatchedBy();
        [$access, $repository] = $this->accounts->accessFor($owner, $command->accountId, $command->repository);

        return $this->reservations->reserve($owner, $command->requestKey, $repository, $access)->id;
    }
}
