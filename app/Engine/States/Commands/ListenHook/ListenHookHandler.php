<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHook;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookAnswer;
use App\Engine\States\Enums\HookMoment;
use App\Engine\States\StateStackHandler;
use Generator;

#[Handles(ListenHookCommand::class)]
final readonly class ListenHookHandler extends StateStackHandler
{
    /**
     * Sends the hook call to the actor's states and returns their answer.
     *
     * @return Generator<int, BusMessage, mixed, HookAnswer>
     */
    public function handle(ListenHookCommand $command, Actor $actor): Generator
    {
        yield from $this->pushMissingRootStates($actor);

        $moment = HookMoment::tryFrom($command->call->event);

        if ($moment === null) {
            return HookAnswer::neutral();
        }

        $result = yield from $this->walkStack($actor, $moment->method(), $command->call);

        return $result->answer();
    }
}
