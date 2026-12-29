<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Shell\Enums\ProcessType;

/**
 * A shell command started running.
 */
final readonly class ProcessCreated implements ProcessEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  bool  $isInBackground  whether it runs beside the agent's work from its start
     * @param  bool  $isOfNative  whether a native child of the agent started it
     * @param  ProcessType  $type  what the command is for, which gives its icon
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public bool $isInBackground,
        public bool $isOfNative,
        public ProcessType $type,
    ) {}
}
