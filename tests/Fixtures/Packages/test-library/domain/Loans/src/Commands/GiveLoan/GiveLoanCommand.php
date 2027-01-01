<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\GiveLoan;

use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Gives the return of a requested loan to an agent.
 *
 * @extends Command<null>
 */
#[Policy(Loan::class, Authorize::Update)]
final readonly class GiveLoanCommand extends Command
{
    public function __construct(
        #[Target(Loan::class)]
        public string $loanId,
        public GiveLoanData $data,
    ) {}
}
