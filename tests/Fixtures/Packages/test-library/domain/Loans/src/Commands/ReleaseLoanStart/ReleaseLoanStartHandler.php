<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\ReleaseLoanStart;

use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Support\LoanBrief;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(ReleaseLoanStartCommand::class)]
final readonly class ReleaseLoanStartHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private LoanBrief $brief) {}

    /**
     * Frees the loan and takes back its brief while the agent still has it from its start; no otherwise.
     */
    public function handle(ReleaseLoanStartCommand $command): bool
    {
        $starting = Loan::query()->heldByAnyOf([$command->actorId])->starting()->whereKey($command->loanId);

        foreach ($starting->option() as $loan) {
            $this->pullBack($loan, $command->actorId);

            return true;
        }

        return false;
    }

    /**
     * Takes the loan and its brief back from the agent.
     */
    private function pullBack(Loan $loan, string $actorId): void
    {
        $record = RecordReference::to(Loan::class, $loan->id);

        $this->brief->delete($loan->asResource());

        $this->agents->withdrawNotices($actorId, [$record->toText()]);

        $loan->pullBack();

        $this->agents->freeGoalsChanged($record);
    }
}
