<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use PhpOption\Option;

/**
 * The journal refused what a running program requested in a hook call, such as a command it may not run.
 */
final readonly class HookCallRefused implements DriverRunEvent
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  Option<string>  $requestId  the id the refused tool request was saved under; none for a stop
     * @param  string  $reason  what the agent read
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public Option $requestId,
        public string $reason,
    ) {}
}
