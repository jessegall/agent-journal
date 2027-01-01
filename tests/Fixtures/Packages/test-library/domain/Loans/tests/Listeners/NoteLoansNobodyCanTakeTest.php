<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Listeners;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\Listeners\NoteLoansNobodyCanTake;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Events\NobodyCanTakeGoal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\MigratesFixtures;

#[TestSubject(NoteLoansNobodyCanTake::class)]
final class NoteLoansNobodyCanTakeTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsAccounts;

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

    public function test_it_is_noted_once_when_the_last_agent_that_could_take_a_loan_is_deleted(): void
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $other = $this->agentActor();
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));
        $loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')));

        $this->dispatch(new RequestLoanCommand($loan->id, RequestLoanData::new()));

        $this->journal->dispatched([
            new DeleteAgentCommand($other->id, DeleteAgentData::new()),
        ], static function (AssertableJournal $journal): void {
            $journal->assertRaised(NobodyCanTakeGoal::class, times: 0);
        });

        $this->journal->dispatched([
            new DeleteAgentCommand($agent->id, DeleteAgentData::new()),
        ], static function (AssertableJournal $journal): void {
            $journal->assertRaised(NobodyCanTakeGoal::class, times: 1);
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ProjectsDomain::class, ShelvesDomain::class, LoansDomain::class];
    }
}
