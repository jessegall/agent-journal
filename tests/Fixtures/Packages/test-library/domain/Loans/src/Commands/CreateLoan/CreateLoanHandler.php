<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\CreateLoan;

use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(CreateLoanCommand::class)]
final readonly class CreateLoanHandler extends CommandHandler
{
    /**
     * Creates the loan.
     */
    public function handle(Actor $actor, CreateLoanData $data): Loan
    {
        return Loan::create($actor, $data);
    }
}
