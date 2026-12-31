<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Enums\ProcessType;

/**
 * A process an agent wants to run on a machine it names.
 */
final class PlaceRequest extends JournalDto
{
    /**
     * @param  DriverRun  $run  the run that starts it
     * @param  string  $machine  the id or the name of the machine, as the agent wrote it
     * @param  ProcessType  $type
     * @param  string  $command
     */
    public function __construct(
        public readonly DriverRun $run,
        public readonly string $machine,
        public readonly ProcessType $type,
        public readonly string $command,
    ) {}
}
