<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Projects\Models\Project;

/**
 * Something happened to the lock of an actor on a project's folder.
 */
#[PlacedIn(Project::class, 'projectId')]
interface StorageLockEvent extends BusMessage
{
    /**
     * The id of the project the folder is of.
     */
    public string $projectId { get; }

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
