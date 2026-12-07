<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Actors\ActorReference;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;
use Domain\Tasks\Commands\TakeTask\TakeTaskCommand;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskHolderService;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * The acting actor takes a task: it is assigned to them when nobody holds it, kept when they do, and refused when
 * another actor holds it.
 */
#[TestsCommand(TakeTaskCommand::class)]
final class TakeTaskTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'tasks',
        'task_runs',
        'agents',
        'inboxes',
        'inbox_members',
        'assignments',
        'shell_receipts',
        'number_groups',
    ];

    public function test_a_task_nobody_holds_is_assigned_to_the_actor_and_kept_on_a_second_take(): void
    {
        $this->journal->owner();
        $task = $this->journal->fixtures(TaskFixtureBuilder::class)->createTask('task');

        $this->journal->asOwner(new TakeTaskCommand($task->id, 1));
        $this->journal->asOwner(new TakeTaskCommand($task->id, 1));

        $owner = ActorReference::of($this->journal->ownerUser());
        $this->assertTrue($this->holderOf($task)->isSameAs($owner));
        $this->assertSame(1, AssignmentRecord::query()->count());
    }

    public function test_a_task_another_actor_holds_is_refused(): void
    {
        $this->journal->owner()->user('Member');
        $task = $this->journal->fixtures(TaskFixtureBuilder::class)->createTask('task');
        $member = AssigneeIdentity::of($this->journal->userCalled('Member'));
        AssignmentRecord::create($task->assignmentIdentity(), $member);

        $this->assertThrows(
            fn () => $this->journal->asOwner(new TakeTaskCommand($task->id, 1)),
            TaskRunTaken::class,
        );
    }

    private function holderOf(Task $task): ActorReference
    {
        return $this->app->make(TaskHolderService::class)->holderOf($task)->get();
    }
}
