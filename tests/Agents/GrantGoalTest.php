<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Machine\MachineShares;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Domain\Core\Agents\Commands\GrantGoal\GrantGoalCommand;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Jobs\HandOutNextGoal;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\TaskGoals;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\AddsMadeUpGoals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;

#[TestSubject(GrantGoalCommand::class)]
final class GrantGoalTest extends EngineTestCase
{
    use AddsMadeUpGoals;
    use CountsDatabaseQueries;
    use SeedsOnlineAgents;

    /**
     * The most queries a hand-out of one task asks while tasks are the only kind of goal, with what follows it:
     * six read whether its chat shows a start, and one checks the last run for a ready project mount at grant time.
     */
    private const int MOST_QUERIES_ONE_KIND = 112;

    public function test_the_row_of_the_agent_is_written_before_the_work_is(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $this->taskFor($agent);
        $offer = $this->offerFor($agent);

        $queries = $this->questionsOf(fn () => $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: false)));
        $writes = array_values(preg_grep('/^\s*(update|insert|delete)/i', $queries));

        $this->assertStringContainsString('agents', $writes[0]);
        $this->assertSame(TaskStatus::Started, $this->taskNow($offer->record->id)->status);
    }

    public function test_an_agent_at_work_or_taking_no_new_tasks_is_granted_nothing(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $this->workInRun($agent, $this->openInbox('Own', [$user, $agent])->id);
        $first = $this->taskFor($agent)->id;
        $second = $this->taskFor($agent, 'Fix the plug')->id;
        $offer = $this->offerFor($agent);
        $this->switchNewTasks($agent, false);

        $refused = $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: true));
        $this->dispatch(new UpdateTaskCommand($second, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
        $this->switchNewTasks($agent, true);
        $busy = $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: true));

        $this->assertFalse($refused);
        $this->assertFalse($busy);
        $this->assertSame(TaskStatus::Open, $this->taskNow($first)->status);
    }

    public function test_the_message_a_turn_began_with_holds_back_no_grant_within_it(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $inboxId = $this->openInbox('Own', [$user, $agent])->id;
        $messageId = $this->domain(InboxesApi::class)->send($inboxId, 'Which one?')->id;
        $this->workInRun($agent, $inboxId);
        $this->asActor($agent, fn () => $this->dispatch(new ReadMessagesCommand([$inboxId], [$messageId => 1])));
        $taskId = $this->taskFor($agent)->id;
        $offer = $this->offerFor($agent);

        $isGranted = $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: true));

        $this->assertTrue($isGranted);
        $this->assertSame(TaskStatus::Started, $this->taskNow($taskId)->status);
    }

    public function test_letting_agents_choose_after_the_offer_stops_the_grant(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;
        $offer = $this->offerFor($agent);
        $this->dispatch(new UpdateSettingCommand(TasksRootState::AGENTS_CHOOSE, true));

        $isGranted = $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: false));

        $this->assertFalse($isGranted);
        $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
    }

    public function test_only_the_source_the_offer_names_grants_it(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $goals = $this->addMadeUpGoals();
        $offer = $goals->offerFor($agent->actorId(), source: GoalSource::class);

        $isGranted = $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: false));

        $this->assertFalse($isGranted);
        $this->assertSame([], $goals->granted);
    }

    public function test_at_capacity_an_idle_agent_is_refused_and_one_in_its_turn_is_not(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENTS_AT_ONCE, 1));
        $busy = $this->onlineAgent();
        $this->workInRun($busy, $this->openInbox('Busy', [$user, $busy])->id);
        $agent = $this->onlineAgent();
        $this->taskFor($agent);
        $offer = $this->offerFor($agent);
        $this->workInRun($agent, $this->openInbox('Own', [$user, $agent])->id);

        $idle = $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: false));
        $inTurn = $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: true));

        $this->assertFalse($idle);
        $this->assertTrue($inTurn);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_a_grant_within_a_turn_needs_a_turn_no_user_stopped(bool $isStopped): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;
        $offer = $this->offerFor($agent);

        if ($isStopped) {
            $run = $this->workInRun($agent, $this->openInbox('Own', [$user, $agent])->id);
            $this->mock(ProcessLauncher::class)->shouldReceive('stop')->andReturnTrue();
            $this->dispatch(new StopDriverRunCommand($run->id));
        }

        $isGranted = $this->dispatch(new GrantGoalCommand($offer, isWithinTurn: true));

        $this->assertFalse($isGranted);
        $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
    }

    public function test_a_task_another_takes_meanwhile_is_lost_and_the_next_one_is_granted(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $first = $this->onlineAgent();
        $second = $this->agentActor();
        $wanted = $this->unassignedTask('Fix the lamp', complexity: 1)->id;
        $next = $this->unassignedTask('Fix the plug', complexity: 1)->id;

        $this->besideAnotherWorker(function (Connection $other) use ($first, $second, $wanted, $next): void {
            $tries = 0;

            Task::updating(static function () use (&$tries, $other, $second, $wanted): void {
                if (++$tries === 1) {
                    $other->table('tasks')->where('id', $wanted)->update(self::startedBy($second));
                }
            });

            $this->app->call([new HandOutNextGoal($first->actorId()), 'handle']);

            $this->assertTrue($this->taskNow($wanted)->isHeldBy($second));
            $this->assertTrue($this->taskNow($next)->isHeldBy($first));
            $this->assertSame(TaskStatus::Started, $this->taskNow($next)->status);
        });
    }

    public function test_of_two_grants_for_one_agent_the_later_one_finds_it_at_work(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $this->workInRun($agent, $this->openInbox('Own', [$user, $agent])->id);
        $mine = $this->taskFor($agent)->id;
        $theirs = $this->taskFor($agent, 'Fix the plug')->id;
        $offer = $this->offerFor($agent);

        $this->besideAnotherWorker(function (Connection $other) use ($agent, $offer, $mine, $theirs): void {
            $tries = 0;

            Agent::retrieved(static function () use (&$tries, $other, $agent, $theirs): void {
                if (++$tries === 1) {
                    $other->table('agents')->where('actor_id', $agent->actorId())->update(['updated_at' => now()]);
                    $other->table('tasks')->where('id', $theirs)->update(self::startedBy($agent));
                }
            });

            $this->assertFalse($this->dispatch(new GrantGoalCommand($offer, isWithinTurn: true)));
            $this->assertSame(TaskStatus::Open, $this->taskNow($mine)->status);
        });
    }

    public function test_the_queries_of_a_grant_with_tasks_as_the_only_kind(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $this->taskFor($agent);

        $queries = $this->questionsOf(fn () => $this->app->call([new HandOutNextGoal($agent->actorId()), 'handle']));

        $this->assertLessThanOrEqual(self::MOST_QUERIES_ONE_KIND, count($queries));
    }

    /**
     * The offer of the next task of the agent.
     */
    private function offerFor(Actor $agent): GoalOffer
    {
        return $this->app->make(TaskGoals::class)->bestFor($agent->actorId())->get();
    }

    /**
     * The values of a task another worker just started.
     *
     * @param  Actor  $holder
     * @return array<string, string>
     */
    private static function startedBy(Actor $holder): array
    {
        return [
            'holder_actor_id' => $holder->actorId(),
            'holding' => TaskHolding::Held->value,
            'status' => TaskStatus::Started->value,
        ];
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
            Task::flushEventListeners();
            Agent::flushEventListeners();
            RefreshDatabaseState::$migrated = false;
            DB::beginTransaction();
        }
    }
}
