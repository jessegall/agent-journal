<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Projects\Enums\FolderMode;
use PhpOption\Option;

/**
 * An agent was created, on a project with the folder it chose, or without one.
 */
final readonly class AgentCreated implements AgentEvent
{
    /**
     * @param  Option<string>  $projectId
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $name,
        public Option $projectId,
        public FolderMode $folderMode,
    ) {}
}
