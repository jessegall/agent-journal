<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when what a storage of a project holds was read and recorded.
 */
final readonly class ProjectStorageContentsRead implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
