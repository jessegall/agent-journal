<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * An actor's turns and commands in a project's folder really ended, so another actor may write there.
 */
final readonly class StorageLockDeleted implements StorageLockEvent
{
    public function __construct(
        public string $projectId,
        public string $lockId,
        public string $storageId,
        public string $actorId,
    ) {}
}
