<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\HearHook;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookAnswer;
use App\Engine\States\Enums\HookMoment;
use App\Engine\States\StackHandler;
use Generator;

#[Handles(HearHookCommand::class)]
final readonly class HearHookHandler extends StackHandler
{
    /**
     * Tells the actor's states about the hook call and answers it.
     *
     * @return Generator<int, BusMessage, mixed, HookAnswer>
     */
    public function handle(Actor $actor, HearHookCommand $command): Generator
    {
        yield from $this->ensureRoots($actor);
        $moment = HookMoment::tryFrom($command->call->event);

        if ($moment === null) {
            return new HookAnswer(HookDecision::Neutral, '');
        }

        $result = yield from $this->walkStack($actor, $moment->method(), $command->call);

        return $result->answer();
    }
}
