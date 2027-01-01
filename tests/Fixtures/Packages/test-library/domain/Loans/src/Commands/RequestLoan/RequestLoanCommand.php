<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\RequestLoan;

use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Asks for the book of a loan to be returned at a priority.
 *
 * @extends Command<null>
 */
#[Atomic]
#[Policy(Loan::class, Authorize::Update)]
final readonly class RequestLoanCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Loan::class)]
        public string $loanId,
        public RequestLoanData $data,
    ) {}
}
