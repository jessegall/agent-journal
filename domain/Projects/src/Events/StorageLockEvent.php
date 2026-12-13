<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to the lock of an actor on a project's folder.
 */
interface StorageLockEvent extends BusMessage
{
    /**
     * The id of the lock the event is about.
     */
    public string $lockId { get; }

    /**
     * The id of the folder the lock is on.
     */
    public string $storageId { get; }

    /**
     * The id of the actor that holds the lock.
     */
    public string $actorId { get; }
}
