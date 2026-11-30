<?php

declare(strict_types=1);

namespace App\Agents;

use App\Accounts\Enums\CommandEntry;
use App\Agents\Commands\ApplyAgentProjectChange\ApplyAgentProjectChangeCommand;
use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\JournalCommands;
use App\Models\Agents\AgentProjectChange;

/**
 * Applies the owner's waiting project access edits once the session they wait for has ended, each on its own.
 */
final readonly class AgentProjectCompletion
{
    private const int SWEEP_LIMIT = 100;

    public function __construct(private JournalCommands $journal) {}

    public function afterSession(string $sessionId): void
    {
        foreach (AgentProjectChange::findWaitingFor($sessionId) as $change) {
            $this->complete($change);
        }
    }

    public function recover(): void
    {
        foreach (AgentProjectChange::findReadyToApply(self::SWEEP_LIMIT) as $change) {
            $this->complete($change);
        }
    }

    private function complete(AgentProjectChange $change): void
    {
        try {
            $this->journal->runAsJournal(
                CommandEntry::HostControl,
                'agent project change',
                new ApplyAgentProjectChangeCommand($change->agent_id, $change->id),
            );
        } catch (CommandRefusal $refusal) {
            report($refusal);
        }
    }
}
