<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\SettleLoan\SettleLoanCommand;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(SettleLoanCommand::class)]
final class SettleLoanTest extends EngineTestCase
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

    public function test_the_holder_is_woken_the_first_time_and_loses_the_loan_the_second(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $loanId = $this->heldLoan($agent);
        $settle = new SettleLoanCommand($loanId, $agent->actorId(), $this->loanOf($loanId)->holder_revision);

        $this->dispatch($settle);

        $woken = $this->loanOf($loanId);

        $this->dispatch($settle);

        $this->assertTrue($woken->is_woken);
        $this->assertTrue($woken->isHeldBy($agent->actorId()));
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
