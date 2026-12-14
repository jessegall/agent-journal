<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\PushActorState;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Puts a state on top of the actor's stack: the direct way in, for tests and setup steps only.
 */
final readonly class PushActorStateCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  string  $type
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $type,
        public array $values,
    ) {}
}
