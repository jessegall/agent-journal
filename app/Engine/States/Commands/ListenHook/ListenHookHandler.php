<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHook;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateStackHandler;
use Generator;

#[Handles(ListenHookCommand::class)]
final readonly class ListenHookHandler extends StateStackHandler
{
    /**
     * Sends the hook call to the actor's states and returns their answer.
     *
     * @param  ListenHookCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, HookResponse>
     */
    public function handle(ListenHookCommand $command, Actor $actor): Generator
    {
        $stack = yield from $this->pushMissingRootStates($actor);

        $hookType = HookType::tryFrom($command->call->event);

        if ($hookType === null) {
            return HookResponse::neutral();
        }

        $result = yield from $this->walkKnownStack($actor, $stack, $hookType, $command->call);

        $this->keepCard($actor, $result->statesLeft());

        return $result->response();
    }
}
