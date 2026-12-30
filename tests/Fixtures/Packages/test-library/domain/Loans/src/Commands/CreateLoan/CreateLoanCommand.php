<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\CreateLoan;

use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Resources\LoanResource;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;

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
