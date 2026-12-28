<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * An actor began to write in a project's folder.
 */
final readonly class StorageLockCreated implements StorageLockEvent
{
    public function __construct(
        public string $projectId,
        public string $lockId,
        public string $storageId,
        public string $actorId,
    ) {}
}
