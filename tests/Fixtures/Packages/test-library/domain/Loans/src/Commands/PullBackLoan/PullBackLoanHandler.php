<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\PullBackLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(PullBackLoanCommand::class)]
final readonly class PullBackLoanHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Frees the loan for another agent.
     */
    public function handle(PullBackLoanCommand $command): void
    {
        $held = Loan::query()->heldByAnyOf([$command->actorId])->unreturned()->whereKey($command->loanId)
            ->asOfRevision($command->holderRevision);

        foreach ($held->option() as $loan) {
            $loan->pullBack();

            $this->agents->freeGoalsChanged(RecordReference::to(Loan::class, $loan->id));
        }
    }
}
