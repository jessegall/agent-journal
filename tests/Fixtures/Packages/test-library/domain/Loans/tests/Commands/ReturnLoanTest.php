<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Commands\ReturnLoan\ReturnLoanCommand;
use Acme\TestLibrary\Loans\Commands\StartForLoan\StartForLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ReturnLoanCommand::class)]
final class ReturnLoanTest extends EngineTestCase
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

    public function test_returning_the_loan_is_the_report_on_the_brief_about_it(): void
    {
        $this->actingOwner();

        Queue::fake();

        $giver = $this->agentActor();
        $loanId = $this->requestedLoan($giver);

        $this->asActor($giver, fn (): mixed => $this->dispatch($this->startFor($loanId)));

        $startedId = Loan::query()->whereKey($loanId)->sole()->holder_actor_id->get();
        $required = $this->app->make(RequiredGoals::class);

        $this->asActor($startedId, fn (): mixed => $this->dispatch(new ReturnLoanCommand($loanId)));
        $this->asActor($startedId, fn (): mixed => $this->dispatch(new ReturnLoanCommand($loanId)));

        $work = AgentAssignment::query()->forChildActor($startedId)->sole();

        $this->assertTrue($work->isAnsweredWithRecord());
        $this->assertSame([], $required->of($startedId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class, ProjectsDomain::class];
    }

    /**
     * The id of a loan the agent asked to have returned.
     */
    private function requestedLoan(Actor $asker): string
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));

        return $this->asActor($asker, function () use ($shelf): string {
            $loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')));

            $this->dispatch(new RequestLoanCommand($loan->id, RequestLoanData::new()));

            return $loan->id;
        });
    }

    /**
     * The start of a Codex agent on the server for the loan.
     */
    private function startFor(string $loanId): StartForLoanCommand
    {
        $providers = $this->app->make(AccountProviderRegistry::class);
        $choice = new AgentChoice($providers->ofDriver(AppServerDriver::class), 'gpt-6-luna', 'low');

        return new StartForLoanCommand($loanId, strtolower((string) Str::ulid()), new OnServer(), $choice);
    }
}
