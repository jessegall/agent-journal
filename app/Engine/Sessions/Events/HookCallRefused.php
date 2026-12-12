<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * The journal refused what a running program asked in a hook call, such as a command it may not run.
 */
final readonly class HookCallRefused implements DriverRunEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}
}
