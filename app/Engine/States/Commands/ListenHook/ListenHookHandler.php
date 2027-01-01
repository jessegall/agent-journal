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
        $queue = $this->queueFor($actor);

        $stack = yield from $this->queued($queue, $this->pushMissingRootStates($actor));

        $hookType = HookType::tryFrom($command->call->event);

        if ($hookType === null) {
            yield from $this->walkQueued($actor, $queue);

            return HookResponse::neutral();
        }

        $walk = $this->walkKnownStack($actor, $stack, $hookType, $command->call);

        $result = yield from $this->queued($queue, $walk);

        yield from $this->finishWalk($actor, $queue, $result);

        return $result->response();
    }
}
