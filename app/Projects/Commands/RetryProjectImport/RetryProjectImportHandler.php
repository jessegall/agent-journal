<?php

declare(strict_types=1);

namespace App\Projects\Commands\RetryProjectImport;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\ImportAccounts;
use App\Models\Projects\ProjectImport;
use App\Models\Projects\ProjectImportBinding;
use App\Projects\Exceptions\ProjectImportRefused;

/**
 * Locks the owner's import and tries it again; another owner's import, or one that did not fail, is refused.
 */
final readonly class RetryProjectImportHandler implements CommandHandler
{
    public function __construct(private ImportAccounts $accounts) {}

    public function handle(RetryProjectImportCommand $command): void
    {
        $import = ProjectImport::findLockedById($command->importId);
        $owner = $command->dispatchedBy();

        if ($import->actor_type !== $owner->type || $import->actor_id !== $owner->id) {
            throw ProjectImportRefused::notTheOwners($import->id);
        }

        foreach (ProjectImportBinding::findOfImport($import->id) as $binding) {
            $this->accounts->recheck($owner, $binding->repository_binding);
        }

        $import->nextAttempt();
    }
}
