<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordSubagentMessage;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\SubagentMessageResource;

/**
 * Keeps what a subagent and its agent wrote each other; only what the journal sees of the two sends it.
 *
 * @extends Command<SubagentMessageResource>
 */
#[InternalCommand]
final readonly class RecordSubagentMessageCommand extends Command
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public SubagentWords $words,
        public string $subject,
    ) {}
}
