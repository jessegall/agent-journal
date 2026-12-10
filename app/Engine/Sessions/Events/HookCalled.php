<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A running program called one of its hooks: the run, its actor, the record it works for, the hook and its tool.
 */
final readonly class HookCalled implements BusMessage
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public string $event,
        public string $toolName,
    ) {}
}
