<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Machinery\Bus;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRecord;
use App\Assignments\Events\AssignmentsChanged;
use App\Bus\Contracts\CommandBus;
use App\Bus\JournalCommandDispatcher;
use App\States\StackTransaction;
use Domain\Plans\Commands\StartPlan\StartPlanCommand;
use Domain\Plans\Events\PlanProgressChanged;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;
use Domain\Plans\Support\Plan\PlanStructureEditor;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\TasksDomain;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Events\TransactionCommitting;
use Illuminate\Events\Dispatcher;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Settings\SwitchesDomainsOff;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The order of writes, events and the commit in the flows whose order must hold, recorded through the real command entries with the real
 * listeners. An event's entry follows the writes of its synchronous listeners, which run before the recorder.
 */
#[TestsMachinery(JournalCommandDispatcher::class)]
#[TimeLimit(seconds: 20, reason: 'Each flow commits through the bus and empties its tables around each test.')]
final class JournalCommandDispatcherBaselineTimelinesTest extends TestCase
{
    use CommitsHookRecords;
    use SwitchesDomainsOff;

    private const array TABLES = [
        'users',
        'tasks',
        'task_runs',
        'plans',
        'phases',
        'phase_tasks',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'links',
        'assignments',
        'shell_receipts',
        'settings_records',
        'accounts',
    ];

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class, TasksDomain::class);
    }

    /**
     * The models whose saves the timelines show.
     */
    private const array MODELS = [
        Task::class,
        TaskRun::class,
        Plan::class,
        AgentStackRecord::class,
    ];

    /**
     * The events the timelines show.
     */
    private const array EVENTS = [
        TaskStarted::class,
        TaskFinished::class,
        AssignmentsChanged::class,
        PlanStarted::class,
        PlanProgressChanged::class,
    ];

    /**
     * @var list<string>
     */
    private array $timeline = [];

    private AgentSession|null $session = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $events = $this->app->make(Dispatcher::class);

        foreach (self::MODELS as $model) {
            $line = self::saved($model);
            $events->listen("eloquent.saved: {$model}", fn () => $this->timeline[] = $line);
        }

        foreach (self::EVENTS as $event) {
            $events->listen($event, fn (object $sent) => $this->timeline[] = class_basename($sent));
        }

        $events->listen(TransactionCommitting::class, function (TransactionCommitting $committing): void {
            if ($committing->connection->transactionLevel() === 1) {
                $this->timeline[] = 'commit';
            }
        });
    }

    /**
     * Task save, run and the task's assignment, TaskStarted's stack push and plan membership inside the
     * transaction, commit, then the public TaskStarted and plan progress; the assignment sends no AssignmentsChanged. After
     * the commit, the plan frames hearing the progress commit on their own.
     */
    public function test_a_task_start_saves_the_task_and_run_pushes_the_stack_then_commits_and_publishes(): void
    {
        $task = $this->taskInWorkingPlan();

        $this->start($task);

        $this->assertSame([
            self::saved(Task::class),
            self::saved(TaskRun::class),
            self::saved(Plan::class),
            self::saved(AgentStackRecord::class),
            'commit',
            self::saved(AgentStackRecord::class),
            'commit',
            'TaskStarted',
            'PlanProgressChanged',
            self::saved(AgentStackRecord::class),
            'commit',
        ], $this->timeline);
    }

    /**
     * A stack-owned start keeps the same order; the stack's transaction is the one that commits.
     */
    public function test_a_stack_owned_task_start_keeps_the_order_and_commits_with_the_stack(): void
    {
        $task = $this->taskInWorkingPlan();

        $this->app->make(StackTransaction::class)->run(fn () => $this->start($task));

        $this->assertSame([
            self::saved(Task::class),
            self::saved(TaskRun::class),
            self::saved(Plan::class),
            self::saved(AgentStackRecord::class),
            'commit',
            self::saved(AgentStackRecord::class),
            'commit',
            'TaskStarted',
            'PlanProgressChanged',
            self::saved(AgentStackRecord::class),
            'commit',
        ], $this->timeline);
    }

    /**
     * A permitted repeat publishes TaskStarted again; the one task work frame stays and takes the task's focus and
     * holder again.
     */
    public function test_a_repeated_start_sends_task_started_again(): void
    {
        $task = $this->taskInPhase();
        $this->start($task);
        $this->timeline = [];

        $this->start($task);

        $this->assertSame(
            [self::saved(Task::class), self::saved(AgentStackRecord::class), 'commit', self::saved(AgentStackRecord::class), 'commit', 'TaskStarted'],
            $this->timeline,
        );
    }

    /**
     * Run with Plans disabled: the start keeps its order and no plan progress is projected.
     */
    public function test_with_plans_disabled_a_task_start_projects_no_plan_progress(): void
    {
        $task = $this->taskInPhase();
        $this->switchDomainOff('plans');
        $this->timeline = [];

        $this->start($task);

        $this->assertSame(
            [
                self::saved(Task::class),
                self::saved(TaskRun::class),
                self::saved(AgentStackRecord::class),
                'commit',
                self::saved(AgentStackRecord::class),
                'commit',
                'TaskStarted',
            ],
            $this->timeline,
        );
    }

    /**
     * Finish saves the task and the run, commits, then TaskFinished and the plan's progress
     * are delivered in the order they were raised; the task's frame and the plan's frame each commit what they received.
     */
    public function test_a_task_finish_saves_the_task_and_run_then_commits_and_publishes(): void
    {
        $task = $this->taskInWorkingPlan();
        $this->start($task);
        $this->timeline = [];

        $this->finish($task);

        $this->assertSame([
            self::saved(Task::class),
            self::saved(TaskRun::class),
            self::saved(Plan::class),
            'commit',
            'TaskFinished',
            self::saved(AgentStackRecord::class),
            'commit',
            'commit',
            'PlanProgressChanged',
            self::saved(AgentStackRecord::class),
            'commit',
        ], $this->timeline);
    }

    /**
     * Run with Plans disabled: the finish keeps its order and no plan progress is projected.
     */
    public function test_with_plans_disabled_a_task_finish_projects_no_plan_progress(): void
    {
        $task = $this->taskInPhase();
        $this->start($task);
        $this->switchDomainOff('plans');
        $this->timeline = [];

        $this->finish($task);

        $this->assertSame(
            [
                self::saved(Task::class),
                self::saved(TaskRun::class),
                'commit',
                'TaskFinished',
                self::saved(AgentStackRecord::class),
                'commit',
                'commit',
            ],
            $this->timeline,
        );
    }

    /**
     * Progress comes from each plan whose counts moved: a task finished and then moved to another plan's phase in the
     * same transaction reports the plan it finished in and the plan it was placed into.
     */
    public function test_a_finish_and_a_move_report_the_progress_of_both_plans_whose_counts_moved(): void
    {
        $task = $this->taskInPhase();
        $this->start($task);
        $finishedIn = (string) Phase::query()->holdingTask($task->id)->value('plan_id');
        $other = $this->phase();
        $progress = $this->progressOfPlans();

        $this->app->make(StackTransaction::class)->run(function () use ($task, $other): void {
            $this->finish($task);
            PhaseTask::query()->where('task_id', $task->id)->delete();
            $this->planStructure()->addTasksAtRevision($other, $other->revision, [$task->id]);
        });

        $this->assertSame([$finishedIn, $other->plan_id], $progress());
    }

    /**
     * A move committed concurrently from a second connection does not change whose counts the finish moved: the plan
     * the task was counted in reports its progress.
     */
    public function test_a_finish_reports_the_plan_it_was_counted_in_despite_a_concurrent_move(): void
    {
        $task = $this->taskInPhase();
        $this->start($task);
        $countedIn = (string) Phase::query()->holdingTask($task->id)->value('plan_id');
        $other = $this->phase();
        $progress = $this->progressOfPlans();
        $database = $this->app->make(DatabaseManager::class);
        $this->app->make('config')->set('database.connections.concurrent', $database->connection()->getConfig());

        $this->app->make(StackTransaction::class)->run(function () use ($task, $other): void {
            $this->finish($task);

            PhaseTask::on('concurrent')->ofTask($task->id)->update(
                ['phase_id' => $other->id],
            );
        });

        $database->purge('concurrent');
        $this->assertSame([$countedIn], $progress());
    }

    /**
     * A plan start pushes the stack only on the true startOnce branch and sends PlanStarted and its opening
     * progress after the commit, which the new frame keeps; starting it again writes and sends nothing.
     */
    public function test_a_plan_start_pushes_the_stack_once_and_a_second_start_sends_nothing(): void
    {
        $plan = $this->phase()->plan()->firstOrFail();
        $this->session ??= $this->startedSession();
        $this->timeline = [];

        $this->asAgent(new StartPlanCommand($plan->id));
        $first = $this->timeline;
        $this->timeline = [];
        $this->asAgent(new StartPlanCommand($plan->id));

        $this->assertSame(
            [
                self::saved(Plan::class),
                self::saved(Plan::class),
                self::saved(AgentStackRecord::class),
                'commit',
                'PlanStarted',
                'PlanProgressChanged',
                self::saved(AgentStackRecord::class),
                'commit',
            ],
            $first,
        );

        $this->assertSame(['commit'], $this->timeline);
    }

    private function taskInPhase(): Task
    {
        return $this->taskIn($this->phase());
    }

    private function taskInWorkingPlan(): Task
    {
        $phase = $this->phase();
        $task = $this->taskIn($phase);
        $this->asAgent(new StartPlanCommand($phase->plan_id));
        $this->timeline = [];

        return $task;
    }

    private function taskIn(Phase $phase): Task
    {
        $task = Task::factory()->create();
        $this->planStructure()->addTasksAtRevision($phase, $phase->revision, [$task->id]);
        $this->session ??= $this->startedSession();
        $this->timeline = [];

        return $task;
    }

    private function phase(): Phase
    {
        return Phase::create(Plan::factory()->create(), 'Work');
    }

    /**
     * The plans each later PlanProgressChanged names.
     *
     * @return callable(): list<string>
     */
    private function progressOfPlans(): callable
    {
        $plans = [];

        $this->app->make(Dispatcher::class)->listen(
            PlanProgressChanged::class,
            function (PlanProgressChanged $changed) use (&$plans): void {
                $plans[] = $changed->planId;
            },
        );

        return function () use (&$plans): array {
            return $plans;
        };
    }

    private function start(Task $task): void
    {
        $this->asAgent(new StartTaskCommand($task->id));
    }

    private function finish(Task $task): void
    {
        $this->asAgent(new FinishTaskCommand($task->id, $task->refresh()->run_number, 'Done.'));
    }

    /**
     * Runs the command as an agent in a session, whose stack a start pushes.
     */
    private function asAgent(object $command): void
    {
        $session = $this->session ??= $this->startedSession();
        $this->journal->actAsAgentIds($session->agent_id, $session->id);
        $this->app->make(CommandBus::class)->run($command);
    }

    private function startedSession(): AgentSession
    {
        return $this->journal->idleAgent('Worker')->startSession('Worker', 'Worker')->sessionCalled('Worker');
    }

    private function planStructure(): PlanStructureEditor
    {
        return $this->app->make(PlanStructureEditor::class);
    }

    /**
     * The timeline line of a saved row of the model.
     *
     * @param  class-string  $model
     */
    private static function saved(string $model): string
    {
        return 'saved '.class_basename($model);
    }
}
