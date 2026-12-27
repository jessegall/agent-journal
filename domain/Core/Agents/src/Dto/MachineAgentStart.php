<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * A request to put an agent on a named machine from a particular run.
 */
final class MachineAgentStart extends JournalDto
{
    /**
     * @param  string  $name
     * @param  RunOrigin  $origin
     * @param  AgentStartOptions  $options
     * @param  Option<string>  $commit
     * @param  Option<string>  $project
     */
    public function __construct(
        public readonly string $name,
        public readonly RunOrigin $origin,
        public readonly AgentStartOptions $options,
        public readonly Option $commit = new None(),
        public readonly Option $project = new None(),
    ) {}
}
