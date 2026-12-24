<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FolderAccessGateway;
use Override;

/**
 * Ends the journal's access to a folder once the other work in it is done: drops its request, has the server take the folder away and waits until it did.
 * Nothing in the folder is touched.
 */
final class UnlinkProjectFolder extends StorageJob
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->awaitRunningWork(...), $this->requestRemoval(...), $this->awaitRemoval(...)];
    }

    /**
     * Goes on once no other work runs in the folder, such as a backup; waits while it does.
     */
    private function awaitRunningWork(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $running = $project->getStorage($operation->storage_id)->getRunningOperations();

        if ($running->contains(static fn (StorageOperation $other): bool => $other->id !== $operation->id)) {
            throw StorageWorkWaiting::forRunningWork();
        }

        return StorageStepResultData::nothing();
    }

    /**
     * Drops a request that still waits and has the server take away a folder it gave.
     */
    private function requestRemoval(
        Project $project,
        StorageOperation $operation,
        FolderAccessGateway $gateway,
    ): StorageStepResultData {
        $grantId = $project->getStorage($operation->storage_id)->id;

        $gateway->cancel($grantId);

        if ($gateway->isGiven($grantId)) {
            $gateway->remove($grantId);
        }

        return StorageStepResultData::nothing();
    }

    /**
     * Goes on once the server no longer gives the folder; waits while it does.
     */
    private function awaitRemoval(
        Project $project,
        StorageOperation $operation,
        FolderAccessGateway $gateway,
    ): StorageStepResultData {
        $grantId = $project->getStorage($operation->storage_id)->id;

        if ($gateway->isGiven($grantId)) {
            throw StorageWorkWaiting::forServer();
        }

        return StorageStepResultData::nothing();
    }
}
