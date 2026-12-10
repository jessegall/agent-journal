<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Contracts\HookInput;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\ScriptMomentRunner;
use Generator;

/** A session without script support has no scripted replies. 
 * @deprecated
 */
final readonly class NoScriptMomentRunner implements ScriptMomentRunner
{
    public function hasHandler(string $sessionId, string $trigger): bool
    {
        return false;
    }

    public function hasMomentHandler(string $sessionId): bool
    {
        return false;
    }

    public function forEvent(string $sessionId, Event $event): Generator
    {
        return yield from [];
    }

    public function forHook(string $sessionId, HookInput $input, NativeHookObservation|null $observation = null): Generator
    {
        return yield from [];
    }
}
