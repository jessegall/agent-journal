<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\PauseLoan\PauseLoanCommand;
use Acme\TestLibrary\Loans\Data\PauseLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(PauseLoanCommand::class)]
final class PauseLoanTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsAccounts;
    use SeedsInbox;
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

    public function test_a_paused_loan_keeps_its_reason_until_the_work_goes_on(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $loanId = $this->heldLoan($agent);

        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new('Lost')));

        $reason = $this->loanOf($loanId)->pause_reason->getOrElse('');

        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new()));

        $this->assertSame('Lost', $reason);
        $this->assertTrue($this->loanOf($loanId)->pause_reason->isEmpty());
    }

    public function test_releasing_a_free_loan_offers_it_to_an_idle_agent(): void
    {
        $owner = $this->actingOwner();
        $loanId = $this->requestedLoan();
        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new('Lost')));
        $agent = $this->agentActor();
        $this->inboxWith($owner, $agent);
        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));

        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new()));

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
