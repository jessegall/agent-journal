<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A command in the background still runs after its end was requested.
 */
final readonly class ProcessStopFailed implements ProcessEvent, ProcessLineEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  string  $subject  what the agent's run works on, such as an inbox
     * @param  string  $name  the words the process is shown by
     * @param  Option<int>  $number
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public string $subject,
        public string $name,
        public Option $number = new None(),
    ) {}
}
