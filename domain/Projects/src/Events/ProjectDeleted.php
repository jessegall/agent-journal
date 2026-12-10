<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project was deleted.
 */
final readonly class ProjectDeleted implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
