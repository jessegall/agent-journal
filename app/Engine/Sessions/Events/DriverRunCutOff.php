<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A run ended in the middle of its turn while nobody asked it to stop, such as by a restart of the journal.
 */
final readonly class DriverRunCutOff implements DriverRunEvent
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  bool  $isToGoOn  whether its agent goes on by itself; not after too many cut-offs in a row
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public bool $isToGoOn,
    ) {}
}
