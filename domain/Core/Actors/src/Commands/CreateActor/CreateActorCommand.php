<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Commands\CreateActor;

use Domain\Core\Actors\Commands\ActorCommand;
use Domain\Core\Actors\Resources\ActorResource;

/**
 * Makes a new actor.
 *
 * @extends ActorCommand<ActorResource>
 */
final readonly class CreateActorCommand extends ActorCommand {}
