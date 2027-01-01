<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\PauseLoan;

use Acme\TestLibrary\Loans\Data\PauseLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Pauses the work on a loan for a reason, or has it go on without one.
 *
 * @extends Command<null>
 */
#[Atomic]
#[Policy(Loan::class, Authorize::Update)]
final readonly class PauseLoanCommand extends Command
{
    public function __construct(
        #[Target(Loan::class)]
        public string $loanId,
        public PauseLoanData $data,
    ) {}
}
