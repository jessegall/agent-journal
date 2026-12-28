<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHooks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;

/**
 * Walks the actor's stack for several hook calls, in their order, and returns what the stack decided on each.
 *
 * @extends Command<list<HookResponse>>
 */
#[Atomic]
#[ChangesOwnRows]
final readonly class ListenHooksCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  list<HookCall>  $calls
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public array $calls,
    ) {}
}
