<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\ReleaseLoansOf;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(ReleaseLoansOfCommand::class)]
final readonly class ReleaseLoansOfHandler extends CommandHandler
{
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

            $freed[] = $loan->id;
        }

        return $freed;
    }
}
