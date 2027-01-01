<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\CancelLoanRequest;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(CancelLoanRequestCommand::class)]
final readonly class CancelLoanRequestHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Takes the request back; a brief that was paused with the loan is owed again.
     */
    public function handle(CancelLoanRequestCommand $command, Loan $loan): void
    {
        $loan->cancelRequest();

        $this->agents->goalPauseChanged(RecordReference::to(Loan::class, $command->loanId));
    }
}
