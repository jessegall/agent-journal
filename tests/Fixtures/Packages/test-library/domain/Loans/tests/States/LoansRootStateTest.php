<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\States;

use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\PauseLoan\PauseLoanCommand;
use Acme\TestLibrary\Loans\Commands\StartForLoan\StartForLoanCommand;
use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Data\PauseLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\States\LoansRootState;
use Acme\TestLibrary\Loans\Tests\Support\SeedsLoans;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(LoansRootState::class)]
final class LoansRootStateTest extends EngineTestCase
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

    public function test_an_idle_agent_is_woken_for_the_loan_it_is_given(): void
    {
        $user = $this->actingOwner();
        $agent = $this->agentActor();

        $this->openInbox('Own', [$user, $agent]);

        $loanId = $this->requestedLoan();

        Queue::fake([StartWithNotice::class]);

        $this->dispatch(new GiveLoanCommand($loanId, GiveLoanData::new($agent->actorId())));

        Queue::assertPushedTimes(StartWithNotice::class, 1);
    }

    public function test_only_the_holder_is_woken_once_when_a_pause_ends(): void
    {
        $user = $this->actingOwner();
        $holder = $this->agentActor();
        $other = $this->agentActor();
        $this->openInbox('Holder', [$user, $holder]);
        $this->openInbox('Other', [$user, $other]);
        Queue::fake([StartWithNotice::class]);
        $loanId = $this->heldLoan($holder);
        Queue::fake([StartWithNotice::class]);

        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new('Lost')));
        Queue::assertNothingPushed();
        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new()));
        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new()));

        Queue::assertPushedTimes(StartWithNotice::class, 1);
        Queue::assertPushed(
            StartWithNotice::class,
            fn (StartWithNotice $job): bool => $job->actorId === $holder->actorId(),
        );
    }

    public function test_a_brief_about_the_loan_does_not_get_a_second_notice(): void
    {
        $this->actingOwner();
        Queue::fake();
        $giver = $this->agentActor();
        $loanId = $this->requestedLoan();
        $providers = $this->app->make(AccountProviderRegistry::class);
        $choice = new AgentChoice($providers->ofDriver(AppServerDriver::class), 'gpt-6-luna', 'low');
        $command = new StartForLoanCommand($loanId, strtolower((string) Str::ulid()), new OnServer(), $choice);
        $this->asActor($giver, fn (): mixed => $this->dispatch($command));
        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new('Lost')));
        Queue::fake([StartWithNotice::class]);

        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new()));

        Queue::assertNotPushed(StartWithNotice::class);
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
