<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Data\VolumeInspectionData;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FolderAccessGateway;
use Illuminate\Container\Container;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * Ends the journal's access to a folder: drops its request, asks the server to take the folder away and waits until it did.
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
        return [
            $this->requestRemoval(...),
            $this->awaitRemoval(...),
        ];
    }

    /**
     * Drops a request that still waits and asks the server to take away a folder it gave.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function requestRemoval(Project $project, StorageOperation $operation): Option
    {
        $gateway = self::gateway();
        $grantId = $project->getStorage($operation->storage_id)->id;

        $gateway->cancel($grantId);

        if ($gateway->isGiven($grantId)) {
            $gateway->remove($grantId);
        }

        return None::create();
    }

    /**
     * Goes on once the server no longer gives the folder; waits while it does.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function awaitRemoval(Project $project, StorageOperation $operation): Option
    {
        $grantId = $project->getStorage($operation->storage_id)->id;

        if (self::gateway()->isGiven($grantId)) {
            throw StorageWorkWaiting::forServer();
        }

        return None::create();
    }

    /**
     * The files the installation and the server share about folder access.
     */
    private static function gateway(): FolderAccessGateway
    {
        return Container::getInstance()->make(FolderAccessGateway::class);
    }
}
