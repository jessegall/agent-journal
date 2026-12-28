<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\NoteProjectDockerUse;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;

/**
 * Notes that the actor used the Docker of its folders until now.
 *
 * @extends ProjectCommand<void>
 */
final readonly class NoteProjectDockerUseCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
