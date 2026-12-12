<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\RepositoryCloner;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\None;

/**
 * Clones the repository of a waiting import with its account's token, then marks the import cloned or failed.
 */
final class CloneRepository implements BusMessage, ShouldQueue
{
    /**
     * A clone is tried once: a second try would find the folder already used.
     */
    public int $tries = 1;

    public function __construct(public readonly string $importId) {}

    /**
     * Clones the import's repository; an import that is gone or no longer waiting is left alone.
     */
    public function handle(SecretStorage $secrets, RepositoryCloner $cloner, CommandBus $commands): void
    {
        foreach (RepositoryImport::findById($this->importId) as $import) {
            if ($import->isWaiting()) {
                $this->clone($import, $secrets, $cloner, $commands);
            }
        }
    }

    // ----------[ Internals ]----------

    /**
     * Clones the import's repository and records how it ended.
     */
    private function clone(
        RepositoryImport $import,
        SecretStorage $secrets,
        RepositoryCloner $cloner,
        CommandBus $commands,
    ): void {
        $account = $import->account;

        try {
            $token = $secrets->open($account->secretReference(), $account->secretOwner());
            $isCloned = $cloner->clone($token, $import->repository, $import->folder);
        } catch (SecretUnreadable) {
            $isCloned = false;
        }

        $status = $isCloned ? RepositoryImportStatus::Cloned : RepositoryImportStatus::Failed;
        $data = UpdateRepositoryImportData::from(['status' => $status]);

        $commands->dispatch(new UpdateRepositoryImportCommand($import->id, $data, None::create()));
    }
}
