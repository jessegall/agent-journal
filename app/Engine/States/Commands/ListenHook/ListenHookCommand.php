<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHook;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\HookCall;

/**
 * Walks the actor's stack for one hook call and returns what the stack decided.
 */
final readonly class ListenHookCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public HookCall $call,
    ) {}
}
