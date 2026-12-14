<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\CreatePublicationVersion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Publishing\Data\CreatePublicationVersionData;

/**
 * Keeps the version of an agent's files that holds exactly the files given: the newest when nothing changed, else the
 * next one; the agent's publication is made the first time it needs one.
 */
final readonly class CreatePublicationVersionCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public CreatePublicationVersionData $data,
    ) {}
}
