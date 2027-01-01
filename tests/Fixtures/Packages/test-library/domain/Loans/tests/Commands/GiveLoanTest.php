<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Data\GiveLoanData;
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

#[TestSubject(GiveLoanCommand::class)]
final class GiveLoanTest extends EngineTestCase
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

    public function test_a_requested_loan_goes_to_one_agent(): void
    {
        $this->actingOwner();

        $first = $this->agentActor();
        $second = $this->agentActor();
        $loanId = $this->heldLoan($first);

        $this->dispatch(new GiveLoanCommand($loanId, GiveLoanData::new($first->actorId())));

        $this->assertThrows(fn () => $this->dispatch(new GiveLoanCommand($loanId, GiveLoanData::new($second->actorId()))), LoanRefused::class);
        $this->assertTrue($this->loanOf($loanId)->isHeldBy($first->actorId()));
        $this->assertSame(1, $this->loanOf($loanId)->holder_revision);
    }

    public function test_a_loan_nobody_asked_back_is_not_given(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $loanId = $this->unaskedLoan();

        $this->assertThrows(fn () => $this->dispatch(new GiveLoanCommand($loanId, GiveLoanData::new($agent->actorId()))), LoanRefused::class);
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
