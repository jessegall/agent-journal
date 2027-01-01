<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Tests\Support;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Support\LoanGoals;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Events\NobodyCanTakeGoal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\ProjectsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\MigratesFixtures;

#[TestSubject(LoanGoals::class)]
final class LoanGoalsTest extends EngineTestCase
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

    public function test_the_most_pressing_free_loan_is_offered_and_granted_once(): void
    {
        $this->actingOwner();
        $first = $this->agentActor();
        $second = $this->agentActor();
        $this->requestedLoan('Odes', 20);
        $pressing = $this->requestedLoan('Elegies', 40);
        $goals = $this->app->make(LoanGoals::class);

        $offer = $goals->bestFor($first->actorId())->get();
        $isGranted = $this->asActor($first, fn (): bool => $goals->grant($offer));
        $again = $this->asActor($second, fn (): bool => $goals->grant(self::offerFor($offer, $second->actorId())));

        $this->assertSame($pressing, $offer->record->id);
        $this->assertTrue($isGranted);
        $this->assertFalse($again);
        $this->assertSame([$first->actorId()], $goals->activeAmong([$first->actorId(), $second->actorId()]));
        $this->assertTrue(Loan::query()->whereKey($pressing)->sole()->isHeldBy($first->actorId()));
    }

    public function test_nothing_is_offered_while_agents_choose_or_nothing_is_wanted_back(): void
    {
        $this->actingOwner();
        $agent = $this->agentActor();
        $goals = $this->app->make(LoanGoals::class);

        $unasked = $goals->bestFor($agent->actorId());
        $this->requestedLoan('Odes', 20);
        $this->dispatch(new UpdateSettingCommand(LoanGoals::AGENTS_CHOOSE, true));
        $choosing = $goals->bestFor($agent->actorId());

        $this->assertTrue($unasked->isEmpty());
        $this->assertTrue($choosing->isEmpty());
    }

    public function test_a_given_loan_is_a_goal_of_its_holder(): void
    {
        $this->actingOwner();
        $agent = $this->agentActor();
        $loanId = $this->requestedLoan('Odes', 30);
        $this->dispatch(new GiveLoanCommand($loanId, $agent->actorId()));

        $items = $this->app->make(LoanGoals::class)->items([$agent->actorId()]);

        $this->assertCount(1, $items);
        $this->assertSame(30, $items[0]->priority);
        $this->assertTrue($items[0]->isActive);
    }

    public function test_nobody_is_said_once_to_take_a_loan_no_agent_qualifies_for(): void
    {
        $this->actingOwner();

        $loanId = $this->unaskedLoan('Odes');

        $this->journal->dispatched([
            new RequestLoanCommand($loanId),
            new RequestLoanCommand($loanId, 30),
        ], static function (AssertableJournal $journal): void {
            $journal->assertRaised(NobodyCanTakeGoal::class, times: 1);
        });
    }

    public function test_an_idle_agent_that_is_online_gets_a_requested_loan(): void
    {
        $this->actingOwner();
        $agent = $this->agentActor();
        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));

        $loanId = $this->requestedLoan('Odes', 20);

        $this->assertTrue(Loan::query()->whereKey($loanId)->sole()->isHeldBy($agent->actorId()));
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
     * The id of a loan the signed-in user asked to have returned.
     */
    private function requestedLoan(string $title, int $priority): string
    {
        $loanId = $this->unaskedLoan($title);

        $this->dispatch(new RequestLoanCommand($loanId, $priority));

        return $loanId;
    }

    /**
     * The id of a loan nobody asked to have returned.
     */
    private function unaskedLoan(string $title): string
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new("Shelf of {$title}")));

        return $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, $title)))->id;
    }

    /**
     * The same offer made to another agent.
     */
    private static function offerFor(GoalOffer $offer, string $actorId): GoalOffer
    {
        return new GoalOffer(
            source: $offer->source,
            record: $offer->record,
            actorId: $actorId,
            giverActorId: $offer->giverActorId,
            holderRevision: $offer->holderRevision,
            priority: $offer->priority,
            isAssigned: $offer->isAssigned,
            isOrdered: $offer->isOrdered,
        );
    }
}
