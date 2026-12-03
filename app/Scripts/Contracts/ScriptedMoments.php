<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Agents\Contracts\HookInput;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Dtos\NativeHookObservation;
use App\States\Contracts\Events\Event;
use Generator;

interface ScriptedMoments
{
    /** @return Generator<int, Command<mixed>> */
    public function handleHook(HookInput $input, NativeHookObservation|null $observation = null): Generator;

    /** @return Generator<int, Command<mixed>> */
    public function handleFact(Event $event): Generator;
}
