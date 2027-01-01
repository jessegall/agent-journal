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
            $record = RecordReference::to(Loan::class, $loan->id);

            $this->brief->withdraw($loan);
            $this->agents->withdrawNotices($command->actorId, [$record->toText()]);
            $loan->takeBack();
            $this->agents->freeGoalsChanged($record);

            return true;
        }

        return false;
    }
}
