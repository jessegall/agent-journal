<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteActorScriptStoreValues;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Scripts\Commands\ScriptCommand;

/**
 * Deletes every value scripts keep for the actor, so their actor stores start again for it; the values of every other
 * actor stay.
 *
 * @extends ScriptCommand<null>
 */
final readonly class DeleteActorScriptStoreValuesCommand extends ScriptCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
