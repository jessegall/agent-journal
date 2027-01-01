<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Support;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use App\Engine\Actors\Contracts\Actor;

/**
 * Seeds loans of the signed-in actor.
 */
trait SeedsLoans
{
    /**
     * The id of a loan nobody asked to have returned.
     */
    private function unaskedLoan(): string
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        return $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')))->id;
    }

    /**
     * The id of a loan that is asked back.
     */
    private function requestedLoan(): string
    {
        $loanId = $this->unaskedLoan();

        $this->dispatch(new RequestLoanCommand($loanId, RequestLoanData::new()));

        return $loanId;
    }

    /**
     * The id of a loan whose return the agent has.
     */
    private function heldLoan(Actor $agent): string
    {
        $loanId = $this->requestedLoan();

        $this->dispatch(new GiveLoanCommand($loanId, GiveLoanData::new($agent->actorId())));

        return $loanId;
    }

    /**
     * The loan as it is now.
     */
    private function loanOf(string $loanId): Loan
    {
        return Loan::query()->whereKey($loanId)->sole();
    }
}
