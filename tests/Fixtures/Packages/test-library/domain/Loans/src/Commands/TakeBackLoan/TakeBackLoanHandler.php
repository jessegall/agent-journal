<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\TakeBackLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(TakeBackLoanCommand::class)]
final readonly class TakeBackLoanHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Frees the loan for another agent.
     */
    public function handle(TakeBackLoanCommand $command): void
    {
        $held = Loan::query()->heldByAnyOf([$command->actorId])->unreturned()->whereKey($command->loanId)
            ->where('holder_revision', $command->holderRevision);

        foreach ($held->option() as $loan) {
            $loan->takeBack();
            $this->agents->freeGoalsChanged(RecordReference::to(Loan::class, $loan->id));
        }
    }
}
