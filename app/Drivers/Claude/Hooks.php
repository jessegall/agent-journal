<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Contracts\ProviderHooks;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Drivers\HookCall;

/**
 * Claude's hooks: the event and tool its payload names, and an answer as the reply its relay plays back. A denied tool
 * call ends with 2 and the reason on standard error, as Claude reads it.
 */
final readonly class Hooks implements ProviderHooks
{
    public const string PROVIDER = 'claude';

    private const int DENIED_EXIT_CODE = 2;

    public function callOf(array $payload): HookCall
    {
        $event = is_string($payload['hook_event_name'] ?? null) ? $payload['hook_event_name'] : '';
        $toolName = is_string($payload['tool_name'] ?? null) ? $payload['tool_name'] : '';

        return new HookCall($event, $toolName, $payload);
    }

    public function replyOf(HookCall $call, HookAnswer $answer): array
    {
        if ($answer->decision === HookDecision::Deny) {
            return ['stdout' => '', 'stderr' => $answer->reason, 'exitCode' => self::DENIED_EXIT_CODE];
        }

        return ['stdout' => '', 'stderr' => '', 'exitCode' => 0];
    }
}
