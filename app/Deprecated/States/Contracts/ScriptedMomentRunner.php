<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts;

use App\Agents\Contracts\HookInput;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Decisions\ContextLine;
use Generator;

/**
 * @deprecated
 */
interface ScriptedMomentRunner
{
    /**
     * @return Generator<int, Command<mixed>|ContextLine>
     */
    public function handleHook(HookInput $input, NativeHookObservation|null $observation = null): Generator;

    /**
     * @return Generator<int, Command<mixed>|Event>
     */
    public function handleFact(Event $event): Generator;
}
