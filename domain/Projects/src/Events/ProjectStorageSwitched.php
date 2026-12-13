<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project works in other files now: a moved or restored volume became its current one.
 */
final readonly class ProjectStorageSwitched implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
