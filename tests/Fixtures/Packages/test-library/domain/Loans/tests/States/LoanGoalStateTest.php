<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\States;

use Acme\TestLibrary\Loans\Commands\CancelLoanRequest\CancelLoanRequestCommand;
use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Commands\ReturnLoan\ReturnLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\States\LoanGoalState;
use Acme\TestLibrary\Loans\Support\LoanGoalSource;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(LoanGoalState::class)]
final class LoanGoalStateTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsAccounts;
    use SeedsInbox;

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

    public function test_a_given_loan_holds_a_stop_once_and_no_more_once_it_is_returned(): void
    {
        [$agent, $loanId] = $this->agentWithLoan();

        $refused = $this->stop($agent, false);
        $passed = $this->stop($agent, true);

        $this->asActor($agent, fn () => $this->dispatch(new ReturnLoanCommand($loanId)));

        $returnedAt = Loan::query()->whereKey($loanId)->sole()->returned_at->get();

        $this->travel(1)->minutes();

        $this->asActor($agent, fn () => $this->dispatch(new ReturnLoanCommand($loanId)));

        $after = $this->stop($agent, false);

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertStringContainsString("test_library_loan:{$loanId}", $refused->reason->getOrElse(''));
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
        $this->assertNotSame(HookDecision::Deny, $after->decision);
        $this->assertSame($returnedAt, Loan::query()->whereKey($loanId)->sole()->returned_at->get());
    }

    public function test_an_idle_agent_is_woken_once_for_the_loan_it_is_given(): void
    {
        $user = $this->actingOwner();
        $agent = $this->agentActor();

        $this->openInbox('Own', [$user, $agent]);

        $loanId = $this->requestedLoan();

        Queue::fake([StartWithNotice::class]);

        $this->dispatch(new GiveLoanCommand($loanId, GiveLoanData::new($agent->actorId())));
        $this->dispatch(new GiveLoanCommand($loanId, GiveLoanData::new($agent->actorId())));

        Queue::assertPushedTimes(StartWithNotice::class, 1);
    }

    public function test_a_loan_left_open_wakes_its_agent_once_and_is_then_taken_back(): void
    {
        [$agent, $loanId] = $this->agentWithLoan();

        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));

        $goals = $this->app->make(LoanGoalSource::class);

        $goals->settle($agent->actorId());

        $woken = Loan::query()->whereKey($loanId)->sole();

        $goals->settle($agent->actorId());

        $after = Loan::query()->whereKey($loanId)->sole();

        $this->assertTrue($woken->is_woken);
        $this->assertTrue($woken->isHeldBy($agent->actorId()));
        $this->assertTrue($after->holder_actor_id->isEmpty());
        $this->assertFalse($goals->settle($agent->actorId()));
    }

    public function test_a_cancelled_loan_request_holds_no_stop_and_stays_unreturned(): void
    {
        [$agent, $loanId] = $this->agentWithLoan();

        $this->dispatch(new CancelLoanRequestCommand($loanId));

        $passed = $this->stop($agent, false);

        $loan = Loan::query()->whereKey($loanId)->sole();

        $this->assertNotSame(HookDecision::Deny, $passed->decision);
        $this->assertTrue($loan->holder_actor_id->isEmpty());
        $this->assertTrue($loan->returned_at->isEmpty());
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
     * An agent that was given the return of a loan the signed-in user asked for.
     *
     * @return array{Actor, string}
     */
    private function agentWithLoan(): array
    {
        $this->actingOwner();

        $agent = $this->agentActor();
        $loanId = $this->requestedLoan();

        $this->dispatch(new GiveLoanCommand($loanId, GiveLoanData::new($agent->actorId())));

        return [$agent, $loanId];
    }

    /**
     * The id of a loan the signed-in user asked to have returned.
     */
    private function requestedLoan(): string
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));
        $loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')));

        $this->dispatch(new RequestLoanCommand($loan->id, RequestLoanData::new()));

        return $loan->id;
    }

    /**
     * The agent wants to stop, again right after a refused stop when the flag says so.
     */
    private function stop(Actor $agent, bool $isAfterRefusal): HookResponse
    {
        $payload = ['stop_hook_active' => $isAfterRefusal];
        $call = new HookCall('Stop', $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
