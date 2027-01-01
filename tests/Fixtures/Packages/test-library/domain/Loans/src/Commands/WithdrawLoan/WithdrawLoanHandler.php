<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\WithdrawLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(WithdrawLoanCommand::class)]
final readonly class WithdrawLoanHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Takes the request back; a brief that was paused with the loan is owed again.
     */
    public function handle(Loan $loan): void
    {
        $loan->withdraw();
        $this->agents->goalPauseChanged(RecordReference::to(Loan::class, $loan->id));
    }
}
