<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Engine\Actors\Commands\ChangeUserRole\ChangeUserRoleCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Commands\JoinAsUser\JoinAsUserCommand;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Exceptions\RefusedGoalOffer;
use Domain\Core\Agents\Jobs\HandOutNextGoal;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\ChooseTaskStart\ChooseTaskStartCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\SettleFreeAgent;
use Domain\Tasks\Support\NextTaskReader;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PDOException;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\AddsMadeUpGoals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\MadeUpGoals;

#[TestSubject(HandOutNextGoal::class)]
final class HandOutNextGoalTest extends EngineTestCase
{
    use AddsMadeUpGoals;
    use AllowsFolderAgents;
    use CountsDatabaseQueries;
    use SeedsOnlineAgents;

    public function test_an_agent_without_a_chat_is_not_given_an_unassigned_goal(): void
    {
        $this->holdHandOuts();

        $this->actor();
        $agent = $this->agentOnModel('gpt-6.1-terra');
        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));
        $task = $this->taskAt(30, TaskReceivers::ANYONE);

        $this->journal->dispatched([
            fn () => $this->handOutNextTo($agent),
        ], function (AssertableJournal $journal) use ($task): void {
            $this->assertSame(TaskStatus::Open, $this->taskNow($task)->status);
            $this->assertTrue($this->taskNow($task)->holder_actor_id->isEmpty());
        });
    }

    #[TestWith([false, TaskHolding::Anyone])]
    #[TestWith([true, TaskHolding::Lost])]
    public function test_deleting_the_last_chat_reopens_the_task(bool $isAssigned, TaskHolding $holding): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->agentOnModel('gpt-6.1-terra');
        $chat = $this->inboxWith($user, $agent);
        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));
        $holder = $isAssigned ? $agent->actorId() : TaskReceivers::ANYONE;
        $task = $this->taskAt(30, $holder);

        $this->handOutNextTo($agent);

        $this->assertStarted($task);

        $this->journal->dispatched([
            new DeleteInboxCommand($chat->id),
            fn () => $this->handOutNextTo($agent),
        ], function (AssertableJournal $journal) use ($task, $holding): void {
            $released = $this->taskNow($task);
            $this->assertSame(TaskStatus::Open, $released->status);
            $this->assertSame($holding, $released->holding);
            $this->assertTrue($released->holder_actor_id->isEmpty());
        });
    }

    #[TestWith([30, 30, 'own'])]
    #[TestWith([20, 30, 'free'])]
    #[TestWith([39, 40, 'free'])]
    #[TestWith([40, 39, 'own'])]
    public function test_the_higher_priority_wins_and_its_own_task_wins_a_tie(int $own, int $free, string $winner): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $tasks = ['free' => $this->taskAt($free, TaskReceivers::ANYONE)];
        $tasks['own'] = $this->taskAt($own, $agent->actorId());

        $this->handOutNextTo($agent);

        $this->assertStarted($tasks[$winner], ...array_values(array_diff_key($tasks, [$winner => true])));
    }

    #[TestWith([30, false, true])]
    #[TestWith([20, true, true])]
    #[TestWith([20, false, false])]
    #[TestWith([10, true, false])]
    public function test_the_order_holds_between_kinds(int $priority, bool $isAssigned, bool $isMadeUpFirst): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $task = $this->taskAt(20, $agent->actorId());
        $goals = $this->addMadeUpGoals();
        $goals->offer = new Some($goals->offerFor($agent->actorId(), $priority, $isAssigned));

        $this->handOutNextTo($agent);

        $this->assertCount((int) $isMadeUpFirst, $goals->granted);
        $this->assertSame($isMadeUpFirst, $this->taskNow($task)->status === TaskStatus::Open);
    }

    #[TestWith([true, 20, MadeUpGoals::class])]
    #[TestWith([false, 20, GoalSource::class])]
    #[TestWith([false, 1000, MadeUpGoals::class])]
    public function test_an_offer_a_kind_may_not_make_is_reported_and_left_out(
        bool $isForAnother,
        int $priority,
        string $source,
    ): void {
        Exceptions::fake();
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $named = $isForAnother ? $this->onlineAgent() : $agent;
        $task = $this->taskAt(10, $agent->actorId());
        $goals = $this->addMadeUpGoals();
        $goals->offer = new Some($goals->offerFor($named->actorId(), $priority, source: $source));

        $this->handOutNextTo($agent);

        $this->assertSame([], $goals->granted);
        $this->assertStarted($task);
        Exceptions::assertReported(RefusedGoalOffer::class);
    }

    public function test_a_kind_offers_and_grants_as_the_agent_the_goal_is_for(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $goals = $this->addMadeUpGoals();
        $goals->offer = new Some($goals->offerFor($agent->actorId()));

        $this->handOutNextTo($agent);

        $this->assertSame([$agent->actorId(), $agent->actorId()], $goals->actingIds);
    }

    public function test_a_kind_that_offers_free_work_to_an_agent_with_given_work_is_passed_over(): void
    {
        $this->holdHandOuts();
        $this->actor();
        [, $child] = $this->assignedFamily();
        $this->dispatch(new RecordActorPresenceCommand($child->actorId));
        $task = $this->taskAt(20, $child->actorId);
        $goals = $this->addMadeUpGoals();
        $goals->offer = new Some($goals->offerFor($child->actorId, priority: 50, isAssigned: false));

        $this->handOutNextTo($child);

        $this->assertSame([], $goals->granted);
        $this->assertStarted($task);
    }

    public function test_free_work_of_someone_who_may_not_put_the_agent_to_work_is_not_given(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $stranger = new Some($this->newActor()->actorId());
        $task = $this->taskAt(20, $agent->actorId());
        $goals = $this->addMadeUpGoals();
        $goals->offer = new Some($goals->offerFor($agent->actorId(), 50, false, giverActorId: $stranger));

        $this->handOutNextTo($agent);

        $this->assertSame([], $goals->granted);
        $this->assertStarted($task);
    }

    public function test_assigned_work_starts_after_whoever_gave_it_stopped_being_owner(): void
    {
        $this->holdHandOuts();
        $owner = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $this->actingAs($owner);
        $this->current()->actAs($owner);
        $agent = $this->onlineAgent();
        $giver = $this->dispatch(new AddUserCommand('Grace', 'Hopper', 'grace@example.com'));
        $this->dispatch(new JoinAsUserCommand($giver->id, 'My-own-words-1'));
        $this->dispatch(new ChangeUserRoleCommand($giver->id, true));
        $task = $this->asActor($giver, fn (): string => $this->taskAt(20, $agent->actorId()));
        $this->dispatch(new ChangeUserRoleCommand($giver->id, false));

        $this->handOutNextTo($agent);

        $this->assertStarted($task);
    }

    public function test_a_source_that_throws_is_reported_and_the_others_still_give_work(): void
    {
        Exceptions::fake();
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $task = $this->taskAt(20, $agent->actorId());
        $goals = $this->addMadeUpGoals();
        $goals->failure = new Some(new RuntimeException('Broken source.'));

        $this->handOutNextTo($agent);

        $this->assertStarted($task);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_a_source_that_throws_at_the_grant_leaves_the_next_offer(): void
    {
        Exceptions::fake();
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $task = $this->taskAt(20, $agent->actorId());
        $goals = $this->addMadeUpGoals();
        $goals->offer = new Some($goals->offerFor($agent->actorId(), priority: 50));
        $goals->grantFailure = new Some(new RuntimeException('Broken grant.'));

        $this->handOutNextTo($agent);

        $this->assertStarted($task);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_a_failure_of_the_database_in_a_source_goes_through(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $goals = $this->addMadeUpGoals();
        $goals->failure = new Some(new PDOException('Lost connection.'));

        $this->expectException(PDOException::class);

        $this->handOutNextTo($agent);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_only_its_own_work_on_another_source_keeps_an_agent_from_more(bool $isItself): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $task = $this->taskAt(20, $agent->actorId());
        $goals = $this->addMadeUpGoals();
        $goals->busyActorIds = [$isItself ? $agent->actorId() : 'somebody-not-asked-about'];

        $this->handOutNextTo($agent);

        $this->assertSame($isItself, $this->taskNow($task)->status === TaskStatus::Open);
    }

    public function test_of_two_tasks_at_one_priority_the_lowest_number_wins(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $first = $this->taskAt(30, $agent->actorId());
        $second = $this->taskAt(30, $agent->actorId());

        $this->handOutNextTo($agent);

        $this->assertStarted($first, $second);
    }

    public function test_a_task_left_to_a_choice_or_blocked_is_passed_over_at_any_priority(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $manual = $this->taskAt(50, $agent->actorId());
        $blocked = $this->taskAt(50, $agent->actorId());
        $plain = $this->taskAt(20, $agent->actorId());
        $this->dispatch(new ChooseTaskStartCommand([$manual], TaskStart::ByChoice));
        $this->dispatch(new BlockTaskCommand($blocked, BlockTaskData::new('Waits for the parts.')));

        $this->handOutNextTo($agent);

        $this->assertStarted($plain, $manual);
        $this->assertSame(TaskStatus::Blocked, $this->taskNow($blocked)->status);
    }

    public function test_an_agent_with_given_work_takes_no_free_task_but_one_assigned_to_it(): void
    {
        $this->holdHandOuts();
        $this->actor();
        [, $child] = $this->assignedFamily();
        $this->dispatch(new RecordActorPresenceCommand($child->actorId));
        $free = $this->taskAt(50, TaskReceivers::ANYONE);
        $own = $this->taskAt(20, $child->actorId);

        $this->handOutNextTo($child);

        $this->assertStarted($own, $free);
    }

    public function test_free_work_elsewhere_is_left_alone_and_an_assigned_task_outside_qualifies(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $project = $this->projectWithFolderAgents($user);
        $agent = $this->onlineAgent();
        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));
        $outside = $this->taskAt(50, TaskReceivers::ANYONE);
        [$elsewhere] = $this->waitingProjectWithoutFolder($user);
        $other = $this->taskAt(50, TaskReceivers::ANYONE, $elsewhere->id);
        $own = $this->taskAt(20, $agent->actorId());

        $this->handOutNextTo($agent);

        $this->assertStarted($own, $outside, $other);
    }

    public function test_the_next_task_comes_in_the_turn_at_capacity_and_an_idle_agent_gets_none(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENTS_AT_ONCE, 1));
        $working = $this->onlineAgent();
        $idle = $this->onlineAgent();
        $done = $this->taskAt(20, $working->actorId());
        $next = $this->taskAt(20, $working->actorId());
        $waiting = $this->taskAt(50, $idle->actorId());
        $this->handOutNextTo($working);
        $this->workInRun($working, $this->openInbox('Busy', [$user, $working])->id);
        $this->handOutNextTo($idle);

        $this->dispatch(new UpdateTaskCommand($done, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
        $call = new HookCall('PostToolUse', [], ToolType::Journal, shellCall: None::create(), toolSummary: None::create());
        $this->dispatch(new ListenHookCommand($working->actorId(), $call));

        $this->assertStarted($next, $waiting);
    }

    public function test_a_turns_end_asks_no_more_with_a_hundred_agents_and_five_hundred_tasks(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $this->shareOneAccount();
        // The first hand-out of all also loads what is kept in the cache from then on.
        $earlier = $this->onlineAgent();
        $this->fillWithTasks([$earlier], 1, 500);
        $this->queriesOfTurnEnd($earlier);
        $first = $this->onlineAgent();
        $this->fillWithTasks([$first], 5, 1000);
        $few = $this->queriesOfTurnEnd($first);

        $agents = array_map(fn (int $number): Actor => $this->onlineAgent(), range(1, 99));
        $this->fillWithTasks($agents, 495, 2000);
        $many = $this->queriesOfTurnEnd($agents[0]);

        $this->assertSame($few, $many);
    }

    public function test_a_strong_agent_leaves_an_easy_task_to_a_cheaper_one_with_nothing_to_do(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $strong = $this->onlineAgent('gpt-6.3-astra');
        $cheap = $this->onlineAgent('gpt-6-luna');
        $taskId = $this->unassignedTask(complexity: 1)->id;

        $this->assertTrue($this->app->make(NextTaskReader::class)->openTaskOf($strong->actorId())->isEmpty());

        $this->handOutNextTo($strong);

        $this->assertTrue($this->taskNow($taskId)->isHeldBy($cheap));
    }

    public function test_a_strong_agent_takes_the_easy_task_when_nobody_cheaper_has_nothing_to_do(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $strong = $this->onlineAgent('gpt-6.3-astra');
        $cheap = $this->onlineAgent('gpt-6-luna');
        $first = $this->unassignedTask(complexity: 1)->id;
        $this->handOutNextTo($cheap);
        $second = $this->unassignedTask(complexity: 1)->id;

        $this->handOutNextTo($strong);

        $this->assertTrue($this->taskNow($first)->isHeldBy($cheap));
        $this->assertTrue($this->taskNow($second)->isHeldBy($strong));
    }

    public function test_an_agent_that_gets_nothing_wakes_the_cheaper_one_once(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $strong = $this->onlineAgent('gpt-6.3-astra');
        $this->onlineAgent('gpt-6-luna');
        $this->unassignedTask(complexity: 1);
        Queue::fake([HandOutNextGoal::class]);

        $this->handOutNextTo($strong);

        Queue::assertPushed(HandOutNextGoal::class, 1);
    }

    /**
     * The id of a new task outside every project, unless one is named, that every model reaches.
     */
    private function taskAt(int $priority, string $holder, string $project = ProjectRecords::NO_PROJECT): string
    {
        $data = CreateTaskData::new(
            title: 'Fix the socket',
            priority: $priority,
            holder: $holder,
            project: $project,
            complexity: 1,
        );

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }

    /**
     * Fails unless the first task is started and the others are still open.
     */
    private function assertStarted(string $taskId, string ...$openIds): void
    {
        $expected = [TaskStatus::Started, ...array_fill(0, count($openIds), TaskStatus::Open)];
        $found = array_map(fn (string $id): TaskStatus => $this->taskNow($id)->status, [$taskId, ...$openIds]);

        $this->assertSame($expected, $found);
    }

    /**
     * Hands the agent its next task as the queue does.
     */
    private function handOutNextTo(Actor $agent): void
    {
        $this->app->call([new HandOutNextGoal($agent->actorId()), 'handle']);
    }

    /**
     * How many questions of the database the end of the agent's turn takes.
     */
    private function queriesOfTurnEnd(Actor $agent): int
    {
        $settle = new SettleFreeAgent($agent->actorId());

        return count($this->questionsOf(fn () => $this->app->call([$settle, 'handle'])));
    }

    /**
     * Gives the agents so many open tasks, one after another, numbered after the start.
     *
     * @param  list<Actor>  $holders
     * @param  int  $count
     * @param  int  $start
     */
    #[WritesRecords('more tasks than commands make in the time of a test')]
    private function fillWithTasks(array $holders, int $count, int $start): void
    {
        $tasks = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $holders[0]->actorId(),
            'number' => $start + $number,
            'title' => "Fix socket {$number}",
            'status' => TaskStatus::Open->value,
            'holder_actor_id' => $holders[$number % count($holders)]->actorId(),
            'holding' => TaskHolding::Held->value,
            'place' => TaskPlace::Outside->value,
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        DB::table('tasks')->insert($tasks);
    }
}
