<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\EditTask\EditTaskCommand;
use Domain\Tasks\Exceptions\TaskRevisionChanged;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A task's title or brief changes at the revision its editor read and moves the revision on; a stale revision is a
 * conflict that keeps the newer text.
 */
#[TestsCommand(EditTaskCommand::class)]
final class EditTaskTest extends TestCase
{
    use RefreshHookDatabase;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->task = $this->tasks()->createTask('First', 'First brief');
    }

    public function test_an_edit_changes_what_it_names_and_moves_the_revision_on(): void
    {
        $brief = 'Second brief';
        $revision = $this->journal->run(new EditTaskCommand($this->task->id, 1, brief: $brief))->get();

        $this->assertSame([2, 'First', $brief], [$revision, $this->task->refresh()->title, $this->task->brief]);
    }

    public function test_a_stale_revision_is_a_conflict(): void
    {
        $this->journal->run(new EditTaskCommand($this->task->id, 1, 'Second'));

        $this->assertThrows(
            fn () => $this->journal->run(new EditTaskCommand($this->task->id, 1, 'Stale')),
            TaskRevisionChanged::class,
        );

        $this->assertSame(['Second', 2], [$this->task->refresh()->title, $this->task->revision]);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
