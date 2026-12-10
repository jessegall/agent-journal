<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\States\Contracts\Events\Event;
use Generator;

/** A session's optional instructions for hook moments and events. 
 * @deprecated
 */
interface ScriptMomentRunner
{
    /** Whether the session’s script handles the given trigger. */
    public function hasHandler(string $sessionId, string $trigger): bool;

    /** Whether the session’s script handles any hook moment. */
    public function hasMomentHandler(string $sessionId): bool;

    /** @return Generator<int, Command<mixed>, mixed, string|null> */
    public function forEvent(string $sessionId, Event $event): Generator;

    /** @return Generator<int, Command<mixed>, mixed, AgentText|null> */
    public function forHook(string $sessionId, HookInput $input, NativeHookObservation|null $observation = null): Generator;
}
