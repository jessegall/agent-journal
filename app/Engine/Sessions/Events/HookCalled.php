<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\ShellCall;
use PhpOption\Option;

/**
 * A running program called one of its hooks: the run, its actor, the record it works for, the hook, its tool and the
 * shell command when the tool is the shell.
 */
final readonly class HookCalled implements BusMessage
{
    /**
     * @param  Option<ShellCall>  $shell
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public string $event,
        public string $toolName,
        public Option $shell,
    ) {}
}
