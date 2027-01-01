<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\RequestLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(RequestLoanCommand::class)]
final readonly class RequestLoanHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Asks for the book back, and offers its return to the agents while nobody has it.
     */
    public function handle(RequestLoanCommand $command, Actor $actor, Loan $loan): void
    {
        $loan->request($actor, $command->data);

        if ($loan->holder_actor_id->isEmpty()) {
            $this->agents->freeGoalsChanged(RecordReference::to(Loan::class, $command->loanId));
        }
    }
}
