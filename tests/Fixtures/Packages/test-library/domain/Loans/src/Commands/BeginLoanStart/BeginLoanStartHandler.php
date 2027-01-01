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
     * Notes that the agent works on each of its loans.
     */
    public function handle(BeginLoanStartCommand $command): void
    {
        $untouched = Loan::query()->heldByAnyOf([$command->actorId])->unreturned()->unworked()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();

        foreach ($untouched as $loan) {
            $loan->startWork();
        }
    }
}
