<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What stands around a process that is to start: why it cannot start for the actor now, as the launcher of its run's
 * driver found it, the project it is for and where it goes.
 */
final class ProcessReadiness extends JournalDto
{
    /**
     * @param  Option<string>  $refusal  none when it can start
     * @param  string  $projectKey  of the project the agent works in, or of the agent itself without one
     * @param  Option<ChosenPlace>  $place  none when it runs beside its agent
     */
    public function __construct(
        public readonly Option $refusal,
        public readonly string $projectKey,
        public readonly Option $place = new None(),
    ) {}
}
