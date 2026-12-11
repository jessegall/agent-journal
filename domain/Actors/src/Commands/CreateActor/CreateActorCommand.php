<?php

declare(strict_types=1);

namespace Domain\Actors\Commands\CreateActor;

use Domain\Actors\Commands\ActorCommand;

/**
 * Makes a new actor.
 */
final readonly class CreateActorCommand extends ActorCommand
{
    public function __construct() {}
}
