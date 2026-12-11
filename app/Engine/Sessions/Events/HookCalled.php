<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Drivers\ShellCall;
use PhpOption\Option;

/**
 * A running program called one of its hooks: the run, its actor, the record it works for, the hook, its tool and the
 * shell command when the tool is the shell.
 */
final readonly class HookCalled implements DriverRunEvent
{
    /**
     * @param  Option<ShellCall>  $shell
     * @param  Option<string>  $detail  the few words of the tool's input that say what the call does
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public string $event,
        public string $toolName,
        public Option $shell,
        public Option $detail,
    ) {}
}
