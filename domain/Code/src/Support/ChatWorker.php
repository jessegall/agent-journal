<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * The agent of a chat that works in a project, and that project.
 */
final class ChatWorker extends JournalDto
{
    public function __construct(
        public readonly AgentContract $agent,
        public readonly string $projectId,
    ) {}
}
