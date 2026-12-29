<?php

declare(strict_types=1);

namespace TestLibrary\Loans\Commands\CreateLoan;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use TestLibrary\Loans\Data\CreateLoanData;
use TestLibrary\Loans\Resources\LoanResource;

/**
 * Creates a loan.
 *
 * @extends Command<LoanResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class CreateLoanCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateLoanData $data) {}
}
