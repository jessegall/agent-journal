<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\SettleLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(SettleLoanCommand::class)]
final readonly class SettleLoanHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Wakes the holder the first time, and after that frees the loan for another.
     */
    public function handle(SettleLoanCommand $command): void
    {
        $held = Loan::query()->heldByAnyOf([$command->actorId])->unreturned()->whereKey($command->loanId)
            ->where('holder_revision', $command->holderRevision);

        foreach ($held->option() as $loan) {
            if (! $loan->is_woken) {
                $loan->leaveOpen();

                continue;
            }

            $loan->takeBack();
            $this->agents->freeGoalsChanged(RecordReference::to(Loan::class, $loan->id));
        }
    }
}
