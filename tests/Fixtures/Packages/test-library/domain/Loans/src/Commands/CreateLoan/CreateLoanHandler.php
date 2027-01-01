<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\CreateLoan;

use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Jobs\ShowBookCarry;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\Job;
use Generator;

#[Handles(CreateLoanCommand::class)]
final readonly class CreateLoanHandler extends CommandHandler
{
    /**
     * Creates the loan and shows its book on the way.
     *
     * @param  Actor  $actor
     * @param  CreateLoanData  $data
     * @return Generator<int, Job, mixed, Loan>
     */
    public function handle(Actor $actor, CreateLoanData $data): Generator
    {
        $loan = Loan::create($actor, $data);

        yield new ShowBookCarry();

        return $loan;
    }
}
