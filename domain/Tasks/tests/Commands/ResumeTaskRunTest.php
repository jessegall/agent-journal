<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Records\Models\AssignmentRecord;
use App\States\Contracts\StateBuilder;
use App\Support\Assign\AssigneeIdentity;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\ResumeTaskRun\ResumeTaskRunCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Exceptions\TaskRunStale;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Support\Str;
use PhpOption\Option;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Seeding\StateStack;

/**
 * A run whose task the agent no longer holds is resumed explicitly, which assigns the task to the agent again.
 */
#[TestsCommand(ResumeTaskRunCommand::class)]
final class ResumeTaskRunTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'tasks',
        'task_runs',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'links',
        'inboxes',
        'inbox_members',
        'assignments',
        'shell_receipts',
        'number_groups',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_an_agent_whose_task_was_unassigned_resumes_and_holds_it_again(): void
    {
        $worker = $this->started('Third');
        $task = $this->tasks()->createTask('task');

        $record = $task->assignmentIdentity();
        $assigneeIdentity = AssigneeIdentity::of($worker->agent()->firstOrFail());
        $holding = AssignmentRecord::create(
            $record,
            $assigneeIdentity,
        );

        $this->runAs($worker, new StartTaskCommand($task->id));
        $run = TaskRun::query()->where('task_id', $task->id)->sole();

        $holding->delete();

        $this->assertNull($this->holderOf($task));
        $this->assertSame(1, $this->runAs($worker, new ResumeTaskRunCommand($run->id))->get());
        $holder = $this->holderOf($task);
        $agent = $worker->agent()->firstOrFail();
        $this->assertTrue($holder !== null && $holder->isSameAs(ActorReference::of($agent)));
    }

    public function test_a_resume_focuses_the_resumed_task_in_the_one_task_work_state(): void
    {
        $worker = $this->started('Fourth');
        $holder = AssigneeIdentity::of($worker->agent()->firstOrFail());
        $first = $this->tasks()->createTask('first');
        $second = $this->tasks()->createTask('second');
        AssignmentRecord::create($first->assignmentIdentity(), $holder);
        AssignmentRecord::create($second->assignmentIdentity(), $holder);
        $this->runAs($worker, new StartTaskCommand($first->id));
        $this->runAs($worker, new StartTaskCommand($second->id));
        $run = TaskRun::query()->where('task_id', $first->id)->sole();
        $work = new TaskWorkStart(TaskResolver::one($first->id)->resolve());
        $working = $this->app->make(StateBuilder::class)->make($work);
        $held = new StateStack($this->app, $worker->target);
        $before = $held->onlyFrameOf($working)->record();

        $this->assertSame(1, $this->runAs($worker, new ResumeTaskRunCommand($run->id))->get());

        $after = $held->onlyFrameOf($working)->record();
        $this->assertSame($before->id, $after->id);
        $this->assertSame($second->id, $this->focusedTaskIn($before->values));
        $this->assertSame($first->id, $this->focusedTaskIn($after->values));
    }

    public function test_a_resume_of_a_run_left_behind_by_a_restart_is_refused_as_stale(): void
    {
        $worker = $this->started('Fifth');
        $task = $this->tasks()->createTask('task');
        AssignmentRecord::create($task->assignmentIdentity(), AssigneeIdentity::of($worker->agent()->firstOrFail()));
        $this->runAs($worker, new StartTaskCommand($task->id));
        $first = TaskRun::query()->where('task_id', $task->id)->sole();
        $this->runAs($worker, new BlockTaskCommand($task->id, 1, 'Waits on the server.'));
        $this->runAs($worker, new StartTaskCommand($task->id));

        $this->assertThrows(fn () => $this->runAs($worker, new ResumeTaskRunCommand($first->id)), TaskRunStale::class);
    }

    /**
     * @return Option<mixed>
     */
    private function runAs(AgentSession $start, StartTaskCommand|ResumeTaskRunCommand|BlockTaskCommand $command): Option
    {
        $this->journal->actAsAgentIds($start->agent_id, $start->id);
        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        return $this->app->make(CommandBus::class)->run($command);
    }

    private function holderOf(Task $task): ActorReference|null
    {
        return $task->fresh()?->holder()->getOrElse(null);
    }

    private function started(string $name): AgentSession
    {
        return $this->journal->idleAgent($name)->startSession($name, $name)->sessionCalled($name);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }

    /**
     * The task the work state's values put in focus: the last one in hand.
     *
     * @param  array<string, mixed>  $values
     */
    private function focusedTaskIn(array $values): string
    {
        $items = $values['tasks']['items'];

        return $items[array_key_last($items)]['taskId'];
    }
}
