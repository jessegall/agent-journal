<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\ReturnLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Notes that the book of a loan came back, by whoever has the return.
 *
 * @extends Command<null>
 */
#[Atomic]
final readonly class ReturnLoanCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Loan::class)]
        public string $loanId,
    ) {}
}
