<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Options\Option;
use App\Engine\Shell\Dto\ProcessSigns;

/**
 * The agent was asked to check on a command it has running in the background.
 */
final readonly class ProcessAskedAbout implements ProcessEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  string  $subject  what the agent's run works on, such as an inbox
     * @param  string  $name  the words the process is shown by
     * @param  ProcessSigns  $signs
     * @param  Option<int>  $stopsAfterMinutes  without an answer; none for a process that is never stopped by itself
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public string $subject,
        public string $name,
        public ProcessSigns $signs,
        public Option $stopsAfterMinutes,
    ) {}
}
