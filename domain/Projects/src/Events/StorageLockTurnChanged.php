<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * The turn of an actor that holds a lock on a project's folder ended or began again.
 */
final readonly class StorageLockTurnChanged implements StorageLockEvent
{
    public function __construct(
        public string $projectId,
        public string $lockId,
        public string $storageId,
        public string $actorId,
    ) {}
}
