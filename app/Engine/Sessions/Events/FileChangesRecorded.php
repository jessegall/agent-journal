<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A driver run's file watcher reported files the run changed.
 */
final readonly class FileChangesRecorded implements DriverRunEvent, FileChangeEvent
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  string  $responsibleActorId  the actor whose stop waits for the checks of the changes: that of the run,
     *                                      or, for a subagent its driver started itself, that of the run it works in
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public string $responsibleActorId,
    ) {}
}
