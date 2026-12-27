<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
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
     */
    public function __construct(
        public readonly string $processId,
        public readonly string $driver,
        public readonly string $actorId,
        public readonly string $runId,
    ) {}
}
