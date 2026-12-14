<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\PublishAgentFiles;

use App\Engine\Bus\Command;

/**
 * Asks for the newest files to be delivered to each of the agents that have started before; an agent that never started
 * takes them at its first start.
 */
final readonly class PublishAgentFilesCommand extends Command
{
    /**
     * @param  list<string>  $actorIds
     */
    public function __construct(public array $actorIds) {}
}
