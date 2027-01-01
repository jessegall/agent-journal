<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\StartForLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Core\Agents\Contracts\AgentPlace;

/**
 * Starts a new agent for a loan and gives it the return at once, so no other takes it while it starts.
 *
 * @extends Command<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class StartForLoanCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Loan::class)]
        public string $loanId,
        public string $requestKey,
        public AgentPlace $location,
        public AgentChoice $choice,
    ) {}
}
