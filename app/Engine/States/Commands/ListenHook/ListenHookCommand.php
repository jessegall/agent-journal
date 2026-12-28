<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHook;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;

/**
 * Walks the actor's stack for one hook call and returns what the stack decided.
 *
 * @extends Command<HookResponse>
 */
#[Atomic]
#[ChangesOwnRows]
final readonly class ListenHookCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public HookCall $call,
    ) {}
}
