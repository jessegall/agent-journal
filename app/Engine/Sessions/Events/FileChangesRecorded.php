<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A driver run's file watcher reported files the run changed.
 */
final readonly class FileChangesRecorded implements DriverRunEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}
}
