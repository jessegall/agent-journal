<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

/**
 * The agents one of the workers handles the hooks of. Every agent falls to one worker, always the same.
 */
final readonly class WorkerShare
{
    /**
     * @param  int  $place  the worker among them, from 0
     * @param  int  $workers  how many workers there are
     */
    public function __construct(
        public int $place = 0,
        public int $workers = 1,
    ) {}

    /**
     * Whether the hooks of the actor fall to this worker.
     */
    public function has(string $actorId): bool
    {
        return crc32($actorId) % $this->workers === $this->place;
    }
}
