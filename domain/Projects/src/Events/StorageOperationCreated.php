<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A piece of work on a project's storage was written down.
 */
final readonly class StorageOperationCreated implements StorageWorkEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
