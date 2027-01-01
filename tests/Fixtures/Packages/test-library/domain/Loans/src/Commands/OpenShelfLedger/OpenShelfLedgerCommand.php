<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\OpenShelfLedger;

use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Resources\LoanResource;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Starts the ledger of a new shelf as its first loan.
 *
 * @extends Command<LoanResource>
 */
final readonly class OpenShelfLedgerCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateLoanData $data) {}
}
