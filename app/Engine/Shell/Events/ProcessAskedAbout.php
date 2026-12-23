<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * The agent was asked whether it still needs a command that has run in the background for long.
 */
final readonly class ProcessAskedAbout implements ProcessEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  string  $subject  what the agent's run works on, such as an inbox
     * @param  string  $name  the words the process is shown by
     * @param  int  $minutesLeft  the minutes the agent has to answer before the command is stopped
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public string $subject,
        public string $name,
        public int $minutesLeft,
    ) {}
}
