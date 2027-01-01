<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Listeners;

use Acme\TestLibrary\Loans\Commands\ReleaseLoansOf\ReleaseLoansOfCommand;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;

/**
 * Gives back the loans of an agent that is gone: all of a deleted one, and those a cleaned up one did not work on yet.
 */
final readonly class ReleaseLoansOfGoneAgent
{
    public function __construct(private CommandBus $commands, private AgentsApi $agents) {}

    /**
     * Frees them and has the journal look for an agent for each.
     */
    public function handle(AgentDeleted|AgentDismissed $gone): void
    {
        $command = new ReleaseLoansOfCommand($gone->actorId, $gone instanceof AgentDismissed);

        foreach ($this->commands->dispatch($command) as $loanId) {
            $this->agents->freeGoalsChanged(RecordReference::to(Loan::class, $loanId));
        }
    }
}
