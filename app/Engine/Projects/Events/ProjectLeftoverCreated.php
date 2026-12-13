<?php

declare(strict_types=1);

namespace App\Engine\Projects\Events;

/**
 * A project was deleted, and what is left of it waits to be cleaned up.
 */
final readonly class ProjectLeftoverCreated implements ProjectLeftoverEvent
{
    public function __construct(public string $deletedId, public string $projectId) {}
}
