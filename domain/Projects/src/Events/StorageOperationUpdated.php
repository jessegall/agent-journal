<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A piece of work on a project's storage came further, or ended.
 */
final readonly class StorageOperationUpdated implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
