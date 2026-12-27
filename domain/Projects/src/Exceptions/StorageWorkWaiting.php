<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use RuntimeException;

/**
 * Work on storage that cannot go on yet, such as an unlink while the server still gives the folder; it goes on at its next run.
 */
final class StorageWorkWaiting extends RuntimeException
{
    /**
     * The server has not taken the folder away yet.
     */
    public static function forServer(): self
    {
        return new self(__('projects.operation.waiting_for_server'));
    }

    /**
     * The wait of an unlink while other work runs in the folder, such as a backup.
     */
    public static function forRunningWork(): self
    {
        return new self(__('projects.storage_work_waiting.for_running_work'));
    }

    /**
     * The wait of files for the volume they come in.
     */
    public static function forVolume(): self
    {
        return new self(__('projects.storage_work_waiting.for_volume'));
    }

    /**
     * The wait of a backup while an agent writes in the folder; it goes on once the agent is done.
     */
    public static function forWriter(string $holderName): self
    {
        return new self(__('projects.storage_work_waiting.for_writer', ['name' => $holderName]));
    }
}
