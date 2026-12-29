<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Commands\CreateLoan;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Extension\TestLibrary\Loans\Data\CreateLoanData;
use Extension\TestLibrary\Loans\Models\Loan;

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
