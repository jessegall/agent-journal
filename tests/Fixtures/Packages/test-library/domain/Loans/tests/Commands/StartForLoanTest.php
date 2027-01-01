<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Commands;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Commands\StartForLoan\StartForLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Support\LoanGoalSource;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Support\HeldGoalWork;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(StartForLoanCommand::class)]
final class StartForLoanTest extends EngineTestCase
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

    public function test_the_loan_is_taken_from_the_start_and_freed_only_when_the_start_fails_for_good(): void
    {
        $this->actingOwner();

        Queue::fake();

        $giver = $this->agentActor();
        $other = $this->agentActor();
        $loanId = $this->requestedLoan($giver);
        $command = $this->startFor($loanId);
        $goals = $this->app->make(LoanGoalSource::class);

        $this->asActor($giver, fn (): mixed => $this->dispatch($command));
        $this->asActor($giver, fn (): mixed => $this->dispatch($command));

        $starting = Loan::query()->whereKey($loanId)->sole();
        $startedId = $starting->holder_actor_id->get();
        $offered = $goals->bestFor($other->actorId());
        $held = $this->app->make(HeldGoalWork::class);
        $works = $held->openWorkOf([$startedId]);
        $isFreed = $held->takeOver($works[0]);
        $isFreedAgain = $held->takeOver($works[0]);
        $after = Loan::query()->whereKey($loanId)->sole();

        $this->assertSame(1, $starting->holder_revision);
        $this->assertTrue($offered->isEmpty());
        $this->assertCount(1, $works);
        $this->assertTrue($isFreed);
        $this->assertFalse($isFreedAgain);
        $this->assertTrue($after->holder_actor_id->isEmpty());
        $this->assertSame($loanId, $goals->bestFor($other->actorId())->get()->record->id);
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
