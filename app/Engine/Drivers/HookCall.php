<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use PhpOption\Option;

/**
 * A hook a program called: its event, such as PreToolUse, the tool it is about when it is about one, the shell command
 * when that tool is the shell, and the payload.
 */
final readonly class HookCall
{
    /**
     * @param  Option<ShellCall>  $shell
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $event,
        public string $toolName,
        public Option $shell,
        public array $payload,
    ) {}
}
