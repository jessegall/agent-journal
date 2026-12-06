<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Drivers\Hooks\Enums\ReplyType;
use App\States\AgentState;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentFocusStore;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Commands\CancelTask\CancelTaskCommand;
use Domain\Tasks\Commands\FocusTask\FocusTaskCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Data\TaskInHand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use Domain\Tasks\Support\States\WorkOnTasksState;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use PhpOption\Option;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\SessionHook;
use Tests\Support\Seeding\StateHandle;

/**
 * One state holds every task an agent works on: the task taken or focused last is in focus, and closing it gives the
 * focus back to the one before it, until the last one closes and the focus goes.
 */
#[TestsState(WorkOnTasksState::class)]
final class WorkOnTasksStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'tasks',
        'task_runs',
        'agent_stacks',
    ];

    private Task $first;

    private Task $second;

    private Task $third;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Ada');
        $this->first = $this->tasks()->createTask('First', 'One.');
        $this->second = $this->tasks()->createTask('Second', 'Two.');
        $this->third = $this->tasks()->createTask('Third', 'Three.');
        $this->journal->actAs('Ada')->run(new StartTaskCommand($this->first->id));
        $this->journal->run(new StartTaskCommand($this->second->id));
    }

    public function test_the_task_taken_last_is_in_focus(): void
    {
        $this->journal->run(new StartTaskCommand($this->third->id));

        $this->assertFocusOn($this->third);
    }

    public function test_closing_the_task_in_focus_focuses_the_one_before_it(): void
    {
        $this->journal->run(new StartTaskCommand($this->third->id));
        $this->journal->run(new FocusTaskCommand($this->first->id));

        $this->journal->run(new CancelTaskCommand($this->first->id, 'Not needed.'));

        $this->assertFocusOn($this->third);
    }

    public function test_closing_a_task_out_of_focus_keeps_the_focus(): void
    {
        $this->journal->run(new CancelTaskCommand($this->first->id, 'Not needed.'));

        $this->assertFocusOn($this->second);
    }

    public function test_closing_the_last_task_takes_the_focus_away(): void
    {
        $this->journal->run(new CancelTaskCommand($this->second->id, 'Not needed.'));
        $this->journal->run(new CancelTaskCommand($this->first->id, 'Not needed.'));

        $this->assertTrue($this->focus()->isEmpty());
    }

    public function test_each_task_counts_its_tool_uses_toward_its_log(): void
    {
        $nearlyDue = array_fill(0, TaskInHand::LOG_DUE_AFTER - 1, SessionHook::toolFinished());

        $this->journal->stateOn('Ada', $this->work(), fn (StateHandle $work) => $work
            ->steps($nearlyDue, fn (StateAssert $state) => $state->replies(ReplyType::Delegate)));
        $this->journal->run(new FocusTaskCommand($this->first->id));

        $this->journal->stateOn('Ada', $this->work(), fn (StateHandle $work) => $work
            ->steps([SessionHook::toolFinished()], fn (StateAssert $state) => $state->replies(ReplyType::Delegate)));
    }

    private function assertFocusOn(Task $task): void
    {
        $this->assertSame($task->id, $this->focus()->get()->id);
    }

    /**
     * @return Option<RecordIdentity>
     */
    private function focus(): Option
    {
        return $this->app->make(AgentFocusStore::class)->focusOf($this->journal->actorCalled('Ada'));
    }

    private function work(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(new TaskWorkStart($this->first));
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
