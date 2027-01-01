<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\BeginLoanStart;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\QueryLimit;

#[Handles(BeginLoanStartCommand::class)]
final readonly class BeginLoanStartHandler extends CommandHandler
{
    /**
     * Holds the loans of the agent like any other from here on.
     */
    public function handle(BeginLoanStartCommand $command): void
    {
        $starting = Loan::query()->heldByAnyOf([$command->actorId])->starting()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();

        foreach ($starting as $loan) {
            $loan->beginStart();
        }
    }
}
