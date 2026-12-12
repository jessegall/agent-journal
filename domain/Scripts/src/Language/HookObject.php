<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Drivers\HookCall;

/**
 * The hook as a script reads it: the provider's event, tool, prompt, shell command and stop, with the same fields for
 * every provider.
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
        return [
            'event' => $call->event,
            'tool' => $call->toolName,
            'prompt' => [
                'text' => $call->promptText(),
            ],
            'shell' => [
                'command' => $call->shellCommand(),
            ],
            'stop' => [
                'closingWords' => $call->closingWords(),
                'isAfterRefusedStop' => $call->isAfterRefusedStop(),
            ],
        ];
    }
}
