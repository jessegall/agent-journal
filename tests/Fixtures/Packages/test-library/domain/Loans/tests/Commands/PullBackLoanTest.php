<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\PullBackLoan\PullBackLoanCommand;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(PullBackLoanCommand::class)]
final class PullBackLoanTest extends EngineTestCase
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

    public function test_a_loan_is_taken_back_only_while_its_holder_is_as_it_was(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $loanId = $this->heldLoan($agent);
        $revision = $this->loanOf($loanId)->holder_revision;

        $this->dispatch(new PullBackLoanCommand($loanId, $agent->actorId(), $revision + 1));

        $isKept = $this->loanOf($loanId)->isHeldBy($agent->actorId());

        $this->dispatch(new PullBackLoanCommand($loanId, $agent->actorId(), $revision));

        $this->assertTrue($isKept);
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
