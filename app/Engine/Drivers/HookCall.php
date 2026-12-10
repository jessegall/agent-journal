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

    /**
     * The shell command of the call; null when the call is not about the shell.
     */
    public function shellCommand(): string|null
    {
        return $this->shell->map(static fn (ShellCall $shell): string => $shell->command)->getOrElse(null);
    }

    /**
     * The prompt text the user sent; null when the call carries none.
     */
    public function promptText(): mixed
    {
        return $this->payload['prompt'] ?? null;
    }

    /**
     * The agent's last message before it stopped; null when the call carries none.
     */
    public function closingWords(): mixed
    {
        return $this->payload['last_assistant_message'] ?? null;
    }

    /**
     * The stop-hook flag the program sent; false when it sent none.
     */
    public function isAfterRefusedStop(): mixed
    {
        return $this->payload['stop_hook_active'] ?? false;
    }
}
