<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Processes\Contracts\RunClaims;
use App\Records\Models\AssignmentRecord;
use App\States\Contracts\StateBuilder;
use App\Support\Assign\AssigneeIdentity;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\ResumeTaskRun\ResumeTaskRunCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Exceptions\TaskRunStale;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Repositories\Support\TaskFinder;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;
use Tests\Support\Seeding\StateStack;

/**
 * A released run is resumed explicitly: a direct holder that lost and regained the task cannot use its old claim but
 * resumes afresh.
 */
#[TestsCommand(ResumeTaskRunCommand::class)]
final class ResumeTaskRunTest extends TestCase
{
    use CommitsHookRows;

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
        'claim_authorizations',
        'shell_receipts',
        'number_groups',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_direct_holder_that_regained_the_task_resumes_afresh(): void
    {
        $worker = $this->started('Third');
        $task = $this->tasks()->createTask('task');

        $holding = AssignmentRecord::create(
            $task->assignmentIdentity(),
            AssigneeIdentity::of($worker->agent()->firstOrFail()),
        );

        $this->runAs($worker, new StartTaskCommand($task->id));
        $run = TaskRun::query()->where('task_id', $task->id)->sole();

        $holding->delete();
        AssignmentRecord::create($task->assignmentIdentity(), AssigneeIdentity::of($worker->agent()->firstOrFail()));

        $this->assertNull($this->holderOf($run));
        $this->assertSame(1, $this->runAs($worker, new ResumeTaskRunCommand($run->id)));
        $holder = $this->holderOf($run);
        $agent = $worker->agent()->firstOrFail();
        $this->assertTrue($holder !== null && $holder->isSameAs(ActorReference::of($agent)));
    }

    public function test_a_resume_lifts_the_held_task_above_another_current_task(): void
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

        $work = new TaskWorkStart($this->app->make(TaskFinder::class)->get($first->id));
        $working = $this->app->make(StateBuilder::class)->make($work);
        $held = new StateStack($this->app, $worker->target);
        $before = $held->onlyFrameOf($working)->record();
        $this->journal->stateOn($worker, $working, fn (StateHandle $state) => $state->steps(
            [],
            fn (StateAssert $stack) => $stack->isCovered(),
        ));

        $this->assertSame(1, $this->runAs($worker, new ResumeTaskRunCommand($run->id)));
        $after = $held->onlyFrameOf($working)->record();
        $this->assertSame($before->id, $after->id);
        $this->assertSame($before->values, $after->values);
        $this->journal->stateOn($worker, $working, fn (StateHandle $state) => $state->steps(
            [],
            fn (StateAssert $stack) => $stack->isOnTop(),
        ));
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

    private function runAs(AgentSession $start, StartTaskCommand|ResumeTaskRunCommand|BlockTaskCommand $command): mixed
    {
        $this->journal->actAsAgentIds($start->agent_id, $start->id);
        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        return $this->app->make(CommandBus::class)->run($command);
    }

    private function holderOf(TaskRun $run): ActorReference|null
    {
        return $this->app->make(RunClaims::class)->holderOf($run->assignmentIdentity())->getOrElse(null);
    }

    private function started(string $name): AgentSession
    {
        return $this->journal->idleAgent($name)->startSession($name, $name)->sessionCalled($name);
    }

    private function tasks(): TaskFixtures
    {
        return $this->journal->fixtures(TaskFixtures::class);
    }
}
