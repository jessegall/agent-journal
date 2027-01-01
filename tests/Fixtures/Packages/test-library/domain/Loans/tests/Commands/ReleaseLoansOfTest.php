<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\BeginLoanStart\BeginLoanStartCommand;
use Acme\TestLibrary\Loans\Commands\ReleaseLoansOf\ReleaseLoansOfCommand;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ReleaseLoansOfCommand::class)]
final class ReleaseLoansOfTest extends EngineTestCase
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

    public function test_all_loans_of_the_agent_are_freed_or_only_those_it_did_not_work_on(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $started = $this->heldLoan($agent);

        $this->dispatch(new BeginLoanStartCommand($agent->actorId()));

        $untouched = $this->heldLoan($agent);

        $first = $this->dispatch(new ReleaseLoansOfCommand($agent->actorId(), true));
        $second = $this->dispatch(new ReleaseLoansOfCommand($agent->actorId()));

        $this->assertSame([$untouched], $first);
        $this->assertSame([$started], $second);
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
