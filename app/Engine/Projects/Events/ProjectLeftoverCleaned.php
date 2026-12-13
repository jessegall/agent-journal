<?php

declare(strict_types=1);

namespace App\Engine\Projects\Events;

/**
 * Everything left of a deleted project was cleaned up; its backups stay.
 */
final readonly class ProjectLeftoverCleaned implements ProjectLeftoverEvent
{
    public function __construct(public string $deletedId, public string $projectId) {}
}
