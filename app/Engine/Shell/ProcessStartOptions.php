<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a process starts with: its command, the agent and the run whose machine it runs on, the token it reports its
 * start and end with, whether its work runs on another machine and the machine its place gives it.
 */
final readonly class ProcessStartOptions
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  string  $runId
     * @param  string  $command
     * @param  string  $token
     * @param  bool  $isExternal
     * @param  Option<string>  $machineId  none beside the agent
     * @param  Option<string>  $workingFolder  the folder to start in; none for the container's own
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public string $runId,
        public string $command,
        public string $token,
        public bool $isExternal = false,
        public Option $machineId = new None(),
        public Option $workingFolder = new None(),
    ) {}
}
