<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\ReturnLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Support\LoanBrief;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(ReturnLoanCommand::class)]
final readonly class ReturnLoanHandler extends CommandHandler
{
    public function __construct(private LoanBrief $brief) {}

    /**
     * Notes the book as back, which also reports on the brief the agent was given about the loan.
     */
    public function handle(Actor $actor, Loan $loan): void
    {
        $loan->returnBy($actor);

        $this->brief->complete($loan->asResource(), $actor->actorId());
    }
}
