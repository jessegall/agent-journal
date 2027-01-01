<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\OpenShelfLedger;

use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(OpenShelfLedgerCommand::class)]
final readonly class OpenShelfLedgerHandler extends CommandHandler
{
    /**
     * Creates the ledger, without a book on the way: the page reads it when the shelf is new.
     *
     * @param  Actor  $actor
     * @param  CreateLoanData  $data
     * @return Loan
     */
    public function handle(Actor $actor, CreateLoanData $data): Loan
    {
        return Loan::create($actor, $data);
    }
}
