<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A shell command finished.
 */
final readonly class ProcessFinished implements ProcessEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  bool  $isInBackground  false for a command its turn waited for, which goes on after it
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public bool $isInBackground = true,
    ) {}
}
