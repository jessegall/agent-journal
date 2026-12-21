<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Events\SubagentAssigned;
use Domain\Core\Agents\Models\AgentAssignment;

/**
 * Keeps the job an agent gave a subagent of the journal.
 */
final readonly class RecordSubagentJob
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the brief of the work.
     */
    public function handle(SubagentAssigned $assigned): void
    {
        $subject = AgentAssignment::query()->forInbox($assigned->inboxId)->firstOrFail()->subject;
        $words = SubagentWords::brief($assigned->briefId);

        $this->commands->dispatch(new RecordSubagentMessageCommand($assigned->agentId, $words, $subject));
    }
}
