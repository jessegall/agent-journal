<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\GrantLoan\GrantLoanCommand;
use Acme\TestLibrary\Loans\Commands\PauseLoan\PauseLoanCommand;
use Acme\TestLibrary\Loans\Data\PauseLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(GrantLoanCommand::class)]
final class GrantLoanTest extends EngineTestCase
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

    public function test_a_free_loan_is_granted_only_as_it_was_offered(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $loanId = $this->requestedLoan();
        $revision = $this->loanOf($loanId)->holder_revision;

        $isStale = $this->dispatch(new GrantLoanCommand($loanId, $agent->actorId(), $revision + 1));
        $isGranted = $this->dispatch(new GrantLoanCommand($loanId, $agent->actorId(), $revision));

        $this->assertFalse($isStale);
        $this->assertTrue($isGranted);
        $this->assertTrue($this->loanOf($loanId)->isHeldBy($agent->actorId()));
    }

    public function test_an_offer_is_not_granted_after_the_loan_is_paused(): void
    {
        $this->actingOwner();
        $agent = $this->agentActor();
        $loanId = $this->requestedLoan();
        $revision = $this->loanOf($loanId)->holder_revision;
        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new('Lost')));

        $granted = $this->dispatch(new GrantLoanCommand($loanId, $agent->actorId(), $revision));

        $this->assertFalse($granted);
        $this->assertTrue($this->loanOf($loanId)->holder_actor_id->isEmpty());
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
