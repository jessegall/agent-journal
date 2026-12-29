<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * Something a driver runs beside its turns, such as a monitor or a command in the background.
 */
final class BesideTask extends JournalDto
{
    /**
     * @param  string  $description
     * @param  Option<string>  $command  the shell line it runs; none for one that runs none
     * @param  bool  $isMonitor  whether it only watches, so the agent can start it again
     */
    public function __construct(
        public readonly string $description,
        public readonly Option $command,
        public readonly bool $isMonitor,
    ) {}
}
