<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\GrantLoan;

use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Goals\GoalCondition;

#[Handles(GrantLoanCommand::class)]
final readonly class GrantLoanHandler extends CommandHandler
{
    /**
     * Gives the loan when it is still wanted back, free and as it was offered.
     */
    public function handle(GrantLoanCommand $command): bool
    {
        $offered = Loan::query()->free()->wanted()->unreturned()->whereKey($command->loanId)
            ->asOfRevision($command->holderRevision);

        foreach ($offered->option()->filter(GoalCondition::isMet(...)) as $loan) {
            $loan->give(GiveLoanData::new($command->actorId));

            return true;
        }

        return false;
    }
}
