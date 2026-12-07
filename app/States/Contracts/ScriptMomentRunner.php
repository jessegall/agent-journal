<?php

declare(strict_types=1);

namespace App\States\Contracts;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\NativeHookObservation;
use App\States\Contracts\Events\Event;
use Generator;

/** A session's optional instructions for hook moments and events. */
interface ScriptMomentRunner
{
    public function hasHandler(string $sessionId, string $trigger): bool;

    public function hasMomentHandler(string $sessionId): bool;

    /** @return Generator<int, Command<mixed>, mixed, string|null> */
    public function forEvent(string $sessionId, Event $event): Generator;

    /** @return Generator<int, Command<mixed>, mixed, AgentText|null> */
    public function forHook(string $sessionId, HookInput $input, NativeHookObservation|null $observation = null): Generator;
}
