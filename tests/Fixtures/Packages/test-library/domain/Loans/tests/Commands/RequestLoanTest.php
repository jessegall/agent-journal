<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\Exceptions\LoanRefused;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(RequestLoanCommand::class)]
final class RequestLoanTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsAccounts;
    use SeedsLoans;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new ShelvesDomain()->migrations());
        $this->migrateFixtures(new LoansDomain()->migrations());
    }

    public function test_a_requested_loan_is_wanted_back_at_the_priority_it_was_asked_at_last(): void
    {
        $this->actingOwner();

        $loanId = $this->unaskedLoan();

        $this->dispatch(new RequestLoanCommand($loanId, RequestLoanData::new(20)));
        $this->dispatch(new RequestLoanCommand($loanId, RequestLoanData::new(40)));

        $this->assertTrue($this->loanOf($loanId)->is_requested);
        $this->assertSame(40, $this->loanOf($loanId)->priority());
    }

    public function test_a_priority_outside_the_scale_is_refused(): void
    {
        $this->actingOwner();

        $loanId = $this->unaskedLoan();

        $this->assertThrows(fn () => $this->dispatch(new RequestLoanCommand($loanId, RequestLoanData::new(51))), LoanRefused::class);
        $this->assertFalse($this->loanOf($loanId)->is_requested);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class, ProjectsDomain::class];
    }
}
