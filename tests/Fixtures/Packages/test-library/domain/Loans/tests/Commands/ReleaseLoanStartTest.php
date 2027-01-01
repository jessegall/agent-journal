<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\ReleaseLoanStart\ReleaseLoanStartCommand;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ReleaseLoanStartCommand::class)]
final class ReleaseLoanStartTest extends EngineTestCase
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

    public function test_a_loan_that_is_not_starting_stays_with_its_holder(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $loanId = $this->heldLoan($agent);

        $isFreed = $this->dispatch(new ReleaseLoanStartCommand($loanId, $agent->actorId()));

        $this->assertFalse($isFreed);
        $this->assertTrue($this->loanOf($loanId)->isHeldBy($agent->actorId()));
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
