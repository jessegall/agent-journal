<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A separate copy or volume of a project was deleted, with exactly what its owner agreed to lose.
 */
final readonly class ProjectStorageDeleted implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
