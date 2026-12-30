<?php

declare(strict_types=1);

namespace App\Engine\Shell;

/**
 * What a process starts with: its command, the agent and the run whose machine it runs on, the token it reports its
 * start and end with and whether its work runs on another machine.
 */
final readonly class ProcessStartOptions
{
    public function __construct(
        public string $processId,
        public string $actorId,
        public string $runId,
        public string $command,
        public string $token,
        public bool $isExternal = false,
    ) {}
}
