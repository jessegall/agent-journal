<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;

/**
 * An agent ends its turn, as the Stop hook of its driver says.
 */
final readonly class TurnEnds
{
    /**
     * The command that the agent's stop sends.
     */
    public static function of(Actor|string $actor): ListenHookCommand
    {
        $actorId = $actor instanceof Actor ? $actor->actorId() : $actor;

        return new ListenHookCommand($actorId, HookCall::ofHookType(HookType::StopRequested));
    }
}
