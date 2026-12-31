<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessHost;

/**
 * Where a process runs: the driver that starts it there, and the actor and the run whose machine that is.
 */
final class ProcessLocation extends JournalDto
{
    /**
     * @param  string  $processId
     * @param  class-string<ProcessHost>  $driver
     * @param  string  $actorId
     * @param  string  $runId
     * @param  Option<string>  $place  the key of its place; none beside its agent
     * @param  Option<string>  $machineId  the machine of that place
     */
    public function __construct(
        public readonly string $processId,
        public readonly string $driver,
        public readonly string $actorId,
        public readonly string $runId,
        public readonly Option $place = new None(),
        public readonly Option $machineId = new None(),
    ) {}
}
