<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHook;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Drivers\HookCall;

/**
 * Walks the actor's stack for one hook call and returns what the stack decided.
 */
final readonly class ListenHookCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public HookCall $call,
    ) {}
}
