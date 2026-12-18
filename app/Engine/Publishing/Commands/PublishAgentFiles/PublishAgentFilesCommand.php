<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\PublishAgentFiles;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Resources\AgentPublicationResource;

/**
 * Requests that the newest files be delivered to each of the agents, their publication made the first time.
 *
 * @extends Command<list<AgentPublicationResource>>
 */
final readonly class PublishAgentFilesCommand extends Command
{
    /**
     * @param  list<string>  $actorIds
     * @param  PublicationMode  $mode  whether a user publishes or the change publishes by itself
     */
    public function __construct(
        #[Target(Actor::class)]
        public array $actorIds,
        public PublicationMode $mode = PublicationMode::ByHand,
    ) {}
}
