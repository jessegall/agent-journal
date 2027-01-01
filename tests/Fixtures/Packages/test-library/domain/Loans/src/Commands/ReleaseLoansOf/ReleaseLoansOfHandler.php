<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\ReleaseLoansOf;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(ReleaseLoansOfCommand::class)]
final readonly class ReleaseLoansOfHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Frees each of those unreturned loans.
     *
     * @param  ReleaseLoansOfCommand  $command
     * @return list<string>
     */
    public function handle(ReleaseLoansOfCommand $command): array
    {
        $freed = [];

        $held = Loan::query()->heldByAnyOf([$command->actorId])->unreturned();

        if ($command->isUntouchedOnly) {
            $held->untouched();
        }

        foreach ($held->inPartsById() as $loan) {
            $loan->release();
            $record = RecordReference::to(Loan::class, $loan->id);
            $this->agents->freeGoalsChanged($record);

            $freed[] = $loan->id;
        }

        return $freed;
    }
}
