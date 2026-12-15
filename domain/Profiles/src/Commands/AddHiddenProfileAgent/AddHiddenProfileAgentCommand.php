<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AddHiddenProfileAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Profiles\Commands\ProfileCommand;

/**
 * Puts an agent a part of the journal brings on that part's hidden profile, found by its key.
 */
final readonly class AddHiddenProfileAgentCommand extends ProfileCommand
{
    public function __construct(
        public string $key,
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
