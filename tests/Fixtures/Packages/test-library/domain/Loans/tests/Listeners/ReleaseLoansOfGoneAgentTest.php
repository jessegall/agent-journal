<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Listeners;

use Acme\TestLibrary\Loans\Commands\BeginLoanStart\BeginLoanStartCommand;
use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\PauseLoan\PauseLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Data\PauseLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\Listeners\ReleaseLoansOfGoneAgent;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ReleaseLoansOfGoneAgent::class)]
final class ReleaseLoansOfGoneAgentTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsAssignments;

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

    public function test_a_deleted_agent_gives_every_loan_back(): void
    {
        $this->actingOwner();

        $alone = $this->agentActor();
        $started = $this->givenLoan('Elegies', $alone->actorId);

        $this->dispatch(new BeginLoanStartCommand($alone->actorId));
        $this->dispatch(new DeleteAgentCommand($alone->id, DeleteAgentData::new()));

        $this->assertFalse(Loan::query()->whereKey($started)->sole()->isHeldBy($alone->actorId));
    }

    public function test_a_cleaned_up_agent_gives_back_the_loans_it_did_not_work_on(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actingOwner();

        [, $child] = $this->assignedFamily();
        $untouched = $this->givenLoan('Odes', $child->actorId);
        $paused = $this->givenLoan('Hymns', $child->actorId);

        $this->dispatch(new PauseLoanCommand($paused, PauseLoanData::new('Waiting for the book')));
        $this->dispatch(new DismissAgentCommand($child->id));

        $this->assertFalse(Loan::query()->whereKey($untouched)->sole()->isHeldBy($child->actorId));
        $this->assertTrue(Loan::query()->whereKey($paused)->sole()->isHeldBy($child->actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ProjectsDomain::class, ShelvesDomain::class, LoansDomain::class];
    }

    /**
     * The id of a loan of the book the actor was given.
     */
    private function givenLoan(string $title, string $actorId): string
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));
        $loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, $title)));

        $this->dispatch(new RequestLoanCommand($loan->id, RequestLoanData::new()));
        $this->dispatch(new GiveLoanCommand($loan->id, GiveLoanData::new($actorId)));

        return $loan->id;
    }
}
