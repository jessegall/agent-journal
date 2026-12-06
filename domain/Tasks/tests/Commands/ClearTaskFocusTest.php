<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\States\Contracts\Work\AgentFocusStore;
use Domain\Tasks\Commands\ClearTaskFocus\ClearTaskFocusCommand;
use Domain\Tasks\Commands\FocusTask\FocusTaskCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * An agent takes a task out of its focus; unfocusing a task it does not focus on leaves the focus where it is.
 */
#[TestsCommand(ClearTaskFocusCommand::class)]
final class ClearTaskFocusTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'tasks',
        'task_runs',
    ];

    public function test_the_focused_task_leaves_the_focus_and_another_task_leaves_it_alone(): void
    {
        $this->journal->owner()->agent('First');
        $first = $this->tasks()->createTask('First', 'One.');
        $second = $this->tasks()->createTask('Second', 'Two.');
        $this->journal->actAs('First')->run(new StartTaskCommand($first->id));
        $this->journal->run(new StartTaskCommand($second->id));
        $this->journal->run(new FocusTaskCommand($first->id));
        $focuses = $this->app->make(AgentFocusStore::class);

        $this->journal->run(new ClearTaskFocusCommand($second->id));
        $this->assertSame($first->id, $focuses->focusOf($this->journal->actorCalled('First'))->get()->id);

        $this->journal->run(new ClearTaskFocusCommand($first->id));
        $this->assertTrue($focuses->focusOf($this->journal->actorCalled('First'))->isEmpty());
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
