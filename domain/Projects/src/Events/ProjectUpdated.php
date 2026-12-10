<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project changed.
 */
final readonly class ProjectUpdated implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
