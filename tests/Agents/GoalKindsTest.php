<?php

declare(strict_types=1);

namespace Tests\Agents;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\GrantGoal\GrantGoalCommand;
use Domain\Core\Agents\Jobs\HandOutNextGoal;
use Domain\Core\Agents\Models\Agent;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Support\TaskGoals;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;
use Tests\Support\MigratesFixtures;

/**
 * Tasks and the loans of the example library as two kinds of goal for the same agents.
 */
#[TestSubject(LoansDomain::class)]
final class GoalKindsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MigratesFixtures;
    use SeedsOnlineAgents;

    /**
     * The most queries the same hand-out asks with loans as a second kind: what that kind looks up.
     */
    private const int MOST_QUERIES_TWO_KINDS = 117;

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

    public function test_a_task_against_a_loan_has_one_winner_and_the_other_waits(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $loanId = $this->requestedLoan(40);
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;

        $this->handOutTo($agent);
        $this->handOutTo($agent);

        $this->assertTrue($this->loanNow($loanId)->isHeldBy($agent->actorId()));
        $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
    }

    public function test_the_queries_of_a_grant_with_tasks_and_loans(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $this->requestedLoan(10);
        $agent = $this->onlineAgent();
        $this->taskFor($agent);

        $queries = $this->questionsOf(fn () => $this->handOutTo($agent));

        $this->assertLessThanOrEqual(self::MOST_QUERIES_TWO_KINDS, count($queries));
    }

    public function test_a_grant_of_a_task_that_meets_one_of_a_loan_for_the_same_agent_loses(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $loanId = $this->requestedLoan(40);
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;
        $offer = $this->app->make(TaskGoals::class)->bestFor($agent->actorId())->get();

        $this->besideAnotherWorker(function (Connection $other) use ($agent, $offer, $taskId, $loanId): void {
            $tries = 0;

            Agent::retrieved(static function () use (&$tries, $other, $agent, $loanId): void {
                if (++$tries === 1) {
                    $other->table('agents')->where('actor_id', $agent->actorId())->update(['updated_at' => now()]);
                    $other->table('test_library_loans')->where('id', $loanId)
                        ->update(['holder_actor_id' => $agent->actorId()]);
                }
            });

            $this->assertFalse($this->dispatch(new GrantGoalCommand($offer, isWithinTurn: false)));
            $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
        });
    }

    public function test_two_agents_handed_work_at_once_get_the_loan_and_the_task_between_them(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $loanId = $this->requestedLoan(40);
        $first = $this->onlineAgent();
        $second = $this->agentActor();
        $taskId = $this->unassignedTask('Fix the lamp', complexity: 1)->id;

        $this->besideAnotherWorker(function (Connection $other) use ($first, $second, $loanId, $taskId): void {
            $tries = 0;

            Loan::updating(static function () use (&$tries, $other, $second, $loanId): void {
                if (++$tries === 1) {
                    $other->table('test_library_loans')->where('id', $loanId)
                        ->update(['holder_actor_id' => $second->actorId()]);
                }
            });

            $this->handOutTo($first);

            $this->assertTrue($this->loanNow($loanId)->isHeldBy($second->actorId()));
            $this->assertTrue($this->taskNow($taskId)->isHeldBy($first));
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }

    /**
     * Has the agent that does nothing handed its next goal.
     */
    private function handOutTo(Actor $agent): void
    {
        $this->app->call([new HandOutNextGoal($agent->actorId()), 'handle']);
    }

    /**
     * The id of a loan the signed-in user asked to have returned.
     */
    private function requestedLoan(int $priority): string
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));
        $loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, 'Odes')));

        $this->dispatch(new RequestLoanCommand($loan->id, RequestLoanData::new($priority)));

        return $loan->id;
    }

    /**
     * The loan as it is now.
     */
    private function loanNow(string $loanId): Loan
    {
        return Loan::query()->whereKey($loanId)->sole();
    }

    /**
     * Does the work outside the transaction of the test, beside a second connection, and has the database made again.
     *
     * @param  callable(Connection): void  $work
     */
    #[WritesRecords('the other worker writes on a connection of its own, as two workers do')]
    private function besideAnotherWorker(callable $work): void
    {
        HookDatabase::invalidateMigrationDigest(DB::connection());
        DB::commit();

        try {
            $other = DB::connectUsing('other_worker', DB::connection()->getConfig());

            $work($other);

            $other->disconnect();
        } finally {
            Loan::flushEventListeners();
            Agent::flushEventListeners();
            RefreshDatabaseState::$migrated = false;
            DB::beginTransaction();
        }
    }
}
