<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\GiveLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(GiveLoanCommand::class)]
final readonly class GiveLoanHandler extends CommandHandler
{
    /**
     * Gives the agent the return.
     */
    public function handle(GiveLoanCommand $command, Loan $loan): void
    {
        $loan->give($command->actorId);
    }
}
