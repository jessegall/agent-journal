<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\StartForLoan;

use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Support\LoanBrief;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(StartForLoanCommand::class)]
final readonly class StartForLoanHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private LoanBrief $brief) {}

    /**
     * Starts the agent, gives it the loan and, when an agent asked, sends the brief; a repeated request changes nothing.
     */
    public function handle(StartForLoanCommand $command, Actor $actor, Loan $loan): void
    {
        if ($loan->hasStartRequest($command->requestKey)) {
            return;
        }

        $parent = $this->agents->findFirst(AgentFilters::forActors($actor->actorId()));

        $started = $this->agents
            ->start($command->location, $command->choice, $loan->title, isChildAgent: new Some($parent->isDefined()))
            ->conversation();

        $holder = GiveLoanData::new($started->agentActorId, $parent->isEmpty(), $command->requestKey);

        $loan->give($holder);

        foreach ($parent as $giver) {
            $this->brief->send($giver, $started, $loan->asResource(), $command);
        }
    }
}
