<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Agents\Exceptions\StackAlreadyClosed;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRecord;
use App\Bus\Contracts\CommandBus;
use App\Bus\ListenerRegistry;
use App\Records\Models\AssignmentRecord;
use App\States\Contracts\StateBuilder;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Tasks\Commands\AddTaskDependency\AddTaskDependencyCommand;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Commands\SkipTaskDependency\SkipTaskDependencyCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskBlocked;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskStartCommitted;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Exceptions\TaskRestartRefused;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\StartNamedTask;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\Fixtures\TestTask;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Event;
use PhpOption\Option;
use RuntimeException;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Tasks\FailsInsideStart;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;

/**
 * An agent starts a task: it opens the task's first run and holds the task, and a retry under the same key gets
 * that run; another agent is refused while it runs, and a task that ended is not started again.
 */
#[TestsCommand(StartTaskCommand::class)]
final class StartTaskTest extends TestCase
{
    private const string OWNED_TASK = 'Owned work';

    use CommitsHookRecords;

    /**
     * The bus commits these commands for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'tasks',
        'task_runs',
        'assignments',
        'agent_stacks',
        'shell_receipts',
        'users',
        'agents',
        'agent_sessions',
        'number_groups',
        'inboxes',
        'inbox_members',
        'task_history',
        'task_dependencies',
        'task_dependency_history',
        'session_tokens',
        'hook_calls',
        'links',
        'settings_records',
    ];

    private const string START_KEY = '01JD8X0G9M3QZ6V4K2STARTKEY1';

    private TaskFixtureBuilder $tasks;

    private Task $dependent;

    private Task $prerequisite;

    private AgentSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('First')->agent('Second', 'read-only-subagent');
        $this->tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task(self::OWNED_TASK, 'Build it.');
    }

    public function test_a_start_opens_one_run_held_by_the_agent_and_a_keyed_retry_gets_it(): void
    {
        $start = new StartTaskCommand($this->tasks->taskCalled(self::OWNED_TASK)->id);

        $run = $this->journal->actAs('First')->run($start, self::START_KEY)->get();
        $retry = $this->journal->run($start, self::START_KEY)->get();

        $this->assertSame([1, 1], [$run, $retry]);

        $this->tasks->assertStarted(self::OWNED_TASK, holderName: 'First')->withTask(self::OWNED_TASK, fn (TestTask $task) => $task
            ->assertRunCount(1));

        $work = new TaskWorkStart(TaskResolver::one($start->taskId)->resolve());
        $working = $this->app->make(StateBuilder::class)->make($work);
        $this->journal->stateOn('First', $working, fn (StateHandle $state) => $state->steps(
            [],
            fn (StateAssert $stack) => $stack->isOnTop(),
        ));
    }

    public function test_another_agent_is_refused_while_the_task_runs(): void
    {
        $work = $this->journal->startScenario(new StartNamedTask(owner: 'Owner', worker: 'First', task: 'Draft'));

        $this->journal->actAs('Second')->assertRefused(
            TaskRunTaken::class,
            fn () => $this->journal->run(new StartTaskCommand($work->task->id)),
        );

        $this->tasks->assertStarted('Draft', holderName: 'First')->withTask('Draft', fn (TestTask $task) => $task
            ->assertRunCount(1));
    }

    public function test_an_agent_outside_the_inbox_that_holds_the_task_is_refused(): void
    {
        $this->journal->sharedInbox('Owner', 'First');
        $task = $this->tasks->taskCalled(self::OWNED_TASK);
        $inbox = $this->journal->sharedInboxOf('Owner', 'First');
        AssignmentRecord::create($task->assignmentIdentity(), $inbox->assigneeIdentity());

        $this->journal->actAs('Second')->assertRefused(
            ActorNotAllowed::class,
            fn () => $this->journal->run(new StartTaskCommand($task->id)),
        );
    }

    public function test_a_task_that_ended_is_not_started_again(): void
    {
        $work = $this->journal->startScenario(new StartNamedTask(owner: 'Owner', worker: 'First', task: 'Draft'));
        $this->journal->run(new FinishTaskCommand($work->task->id, $work->run->run_number, 'Done.'));

        $this->journal->assertRefused(
            TaskRestartRefused::class,
            fn () => $this->journal->run(new StartTaskCommand($work->task->id)),
        );
    }

    public function test_a_start_outside_the_browser_sends_one_page_signal_after_its_commit(): void
    {

        Event::fake([TaskStartCommitted::class]);
        $task = $this->tasks()->createTask('task');
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->app->make(CommandBus::class)->run(new StartTaskCommand($task->id));

        Event::assertDispatchedTimes(TaskStartCommitted::class, 1);

        Event::assertDispatched(
            TaskStartCommitted::class,
            fn (TaskStartCommitted $sent) => $sent->taskId === $task->id,
        );
    }

    public function test_an_unmet_wait_keeps_the_task_out_of_starts_until_its_prerequisite_finishes(): void
    {
        $this->prerequisite = $this->tasks()->createTask('Prepare records');
        $this->dependent = $this->tasks()->createTask('Publish records');
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->runCommand(new AddTaskDependencyCommand($this->dependent->id, $this->prerequisite->id));

        $this->assertThrows(
            fn () => $this->runCommand(new StartTaskCommand($this->dependent->id)),
            TaskDependenciesUnmet::class,
        );

        $this->runCommand(new StartTaskCommand($this->prerequisite->id));
        $this->runCommand(new FinishTaskCommand($this->prerequisite->id, 1, 'Done.'));

        $this->assertSame(1, $this->runCommand(new StartTaskCommand($this->dependent->id))->get());
    }

    public function test_a_skipped_wait_makes_the_task_startable(): void
    {
        $this->prerequisite = $this->tasks()->createTask('Prepare records');
        $this->dependent = $this->tasks()->createTask('Publish records');
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->runCommand(new AddTaskDependencyCommand($this->dependent->id, $this->prerequisite->id));

        $this->runCommand(
            new SkipTaskDependencyCommand($this->dependent->id, $this->prerequisite->id, 'Done by hand.'),
        );

        $this->assertSame(1, $this->runCommand(new StartTaskCommand($this->dependent->id))->get());
    }

    public function test_a_blocked_task_with_a_new_unmet_wait_cannot_restart_and_a_repeat_start_keeps_the_run(): void
    {
        $this->prerequisite = $this->tasks()->createTask('Prepare records');
        $this->dependent = $this->tasks()->createTask('Publish records');
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->assertSame(1, $this->runCommand(new StartTaskCommand($this->dependent->id))->get());
        $this->assertSame(1, $this->runCommand(new StartTaskCommand($this->dependent->id))->get());

        $this->runCommand(new BlockTaskCommand($this->dependent->id, 1, 'Waits for records.'));
        $this->runCommand(new AddTaskDependencyCommand($this->dependent->id, $this->prerequisite->id));

        $this->assertThrows(
            fn () => $this->runCommand(new StartTaskCommand($this->dependent->id)),
            TaskDependenciesUnmet::class,
        );
    }

    public function test_starting_a_task_sends_task_started_with_the_starter_each_time_it_is_started(): void
    {
        $task = Task::factory()->create();
        $sent = $this->recordedSends();

        $this->runAsOwner(new StartTaskCommand($task->id));
        $this->runAsOwner(new StartTaskCommand($task->id));

        $classes = array_map(fn (object $event) => $event::class, $sent());

        $this->assertSame([TaskStarted::class, TaskStarted::class], $classes);

        $this->assertSame($this->journal->ownerUser()->id, $sent()[0]->actor->id);
        $this->assertEquals($sent()[0], unserialize(serialize($sent()[0])));
    }

    public function test_the_start_and_its_repeat_each_name_the_actor_that_started_the_task(): void
    {
        $this->session = $this->journal->idleAgent('Worker')
            ->startSession('Worker', 'Worker')
            ->sessionCalled('Worker');

        $task = $this->tasks()->createTask('task');
        $started = $this->received(TaskStarted::class);

        $this->start($task);
        $this->start($task);

        $actor = ActorReference::fromText("agent:{$this->session->agent_id}");
        $this->assertCount(2, $started());
        $this->assertTrue($started()[0]->actor->isSameAs($actor));
        $this->assertSame($task->id, $started()[1]->taskId);
    }

    public function test_a_start_onto_a_closed_stack_rolls_the_start_back(): void
    {
        $task = $this->tasks->taskCalled(self::OWNED_TASK);

        $agentStackRecord = AgentStackRecord::query()->withoutGlobalScopes()->forTarget($this->journal->sessionOf('First')->target)->sole();

        $agentStackRecord
            ->closeAt(CarbonImmutable::now());

        $this->journal->actAs('First');

        $this->assertThrows(fn () => $this->journal->run(new StartTaskCommand($task->id)), StackAlreadyClosed::class);
        $stored = $task->refresh();

        $this->assertSame([TaskStatus::Open, 0], [$stored->status, $stored->run_number]);
    }

    public function test_a_failure_inside_the_start_leaves_no_task_run_or_stack_change(): void
    {
        $this->session = $this->journal->idleAgent('Worker')
            ->startSession('Worker', 'Worker')
            ->sessionCalled('Worker');

        $task = $this->tasks()->createTask('task');
        $stackRecords = AgentStackRecord::query()->withoutGlobalScopes()->count();

        $this->app->instance(ListenerRegistry::class, new ListenerRegistry([
            TaskStarted::class => [FailsInsideStart::class.'@handle'],
        ]));

        $this->assertThrows(fn () => $this->start($task), RuntimeException::class);

        $this->assertSame(TaskStatus::Open, $task->refresh()->status);
        $taskRun = TaskRun::query()->where('task_id', $task->id)->count();
        $this->assertSame(0, $taskRun);
        $agentStackRecord = AgentStackRecord::query()->withoutGlobalScopes()->count();
        $this->assertSame($stackRecords, $agentStackRecord);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }

    /**
     * @return Option<mixed>
     */
    private function runCommand(object $command): Option
    {
        return $this->journal->run($command);
    }

    private function runAsOwner(object $command): void
    {
        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $this->app->make(CommandBus::class)->run($command);
    }

    /**
     * The domains this test uses beside core: Profiles ships the read-only subagent's profile.
     */
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(TasksDomain::class);
    }

    /**
     * The facts of Tasks the commands send from now on, in the order they reach their listeners.
     *
     * @return Closure(): list<object>
     */
    private function recordedSends(): Closure
    {
        $sent = [];

        $events = [
            TaskStarted::class,
            TaskFinished::class,
            TaskBlocked::class,
            TaskCancelled::class,
        ];

        foreach ($events as $event) {
            $this->app->make(Dispatcher::class)->listen($event, function (object $fact) use (&$sent): void {
                $sent[] = $fact;
            });
        }

        return function () use (&$sent): array {
            return $sent;
        };
    }

    private function start(Task $task): void
    {
        $this->journal->actAsAgentIds($this->session->agent_id, $this->session->id);
        $this->app->make(CommandBus::class)->run(new StartTaskCommand($task->id));
    }

    /**
     * Each event of the class the dispatcher delivers from now on.
     *
     * @template TEvent of object
     *
     * @param  class-string<TEvent>  $event
     * @return callable(): list<TEvent>
     */
    private function received(string $event): callable
    {
        $received = [];

        $this->app->make(Dispatcher::class)->listen($event, function (object $sent) use (&$received): void {
            $received[] = $sent;
        });

        return function () use (&$received): array {
            return $received;
        };
    }
}
