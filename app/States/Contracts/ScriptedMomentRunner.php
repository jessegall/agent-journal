<?php

declare(strict_types=1);

namespace App\States\Contracts;

use App\Agents\Contracts\HookInput;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\NativeHookObservation;
use App\States\Contracts\Events\Event;
use App\States\Decisions\ContextLine;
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
