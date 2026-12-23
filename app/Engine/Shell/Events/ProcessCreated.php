<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A shell command started running.
 */
final readonly class ProcessCreated implements ProcessEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  bool  $isInBackground  whether it runs beside the agent's work from its start
     * @param  bool  $isOfSubagent  whether a native child of the agent started it
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public bool $isInBackground,
        public bool $isOfSubagent,
    ) {}
}
