<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;

/**
 * The hook a script reads as its object hook: the provider's event, the tool, the prompt, the shell command and the
 * stop, the same fields from every provider.
 */
final readonly class HookObject
{
    /**
     * The hook call's values as the object hook.
     *
     * @return array<string, mixed>
     */
    public static function of(HookCall $call): array
    {
        $payload = $call->payload;
        $command = $call->shell->map(static fn (ShellCall $shell): string => $shell->command)->getOrElse(null);

        return [
            'event' => $call->event,
            'tool' => $call->toolName,
            'prompt' => ['text' => $payload['prompt'] ?? null],
            'shell' => ['command' => $command],
            'stop' => [
                'closingWords' => $payload['last_assistant_message'] ?? null,
                'isAfterRefusedStop' => $payload['stop_hook_active'] ?? false,
            ],
        ];
    }
}
