<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\CancelLoanRequest;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Takes back the request to have the book of a loan returned.
 *
 * @extends Command<null>
 */
#[Atomic]
#[Policy(Loan::class, Authorize::Update)]
final readonly class CancelLoanRequestCommand extends Command
{
    public function __construct(
        #[Target(Loan::class)]
        public string $loanId,
    ) {}
}
