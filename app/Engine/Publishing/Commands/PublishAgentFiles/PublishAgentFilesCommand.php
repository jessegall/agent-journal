<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\PublishAgentFiles;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Asks for the newest files to be delivered to each of the agents, their publication made the first time.
 */
final readonly class PublishAgentFilesCommand extends Command
{
    /**
     * @param  list<string>  $actorIds
     */
    public function __construct(
        #[Target(Actor::class)]
        public array $actorIds,
    ) {}
}
