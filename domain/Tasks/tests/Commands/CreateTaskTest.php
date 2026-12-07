<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Bus\Exceptions\CommandInputInvalid;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestProjectFactory;

/**
 * Creating a task files an open task of the project with its title and brief, takes the next task number and records
 * its creator; a task with no title is refused.
 */
#[TestsCommand(CreateTaskCommand::class)]
final class CreateTaskTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_an_open_task_is_filed_with_the_next_number_and_its_creator(): void
    {
        $brief = 'Second brief';
        $projectId = TestProjectFactory::local()->id;
        $firstId = $this->journal->asOwner(
            new CreateTaskCommand(title: 'First', brief: 'First brief', projectId: $projectId),
        )->get();

        $secondId = $this->journal->asOwner(
            new CreateTaskCommand(title: 'Second', brief: $brief, projectId: $projectId),
        )->get();

        $first = Task::query()->findOrFail($firstId->id);
        $second = Task::query()->findOrFail($secondId->id);
        $owner = $this->journal->actorCalled('Owner');
        $filed = [$second->title, $second->brief, $second->status];
        $this->assertSame(['Second', $brief, TaskStatus::Open], $filed);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertSame([$owner->type, $owner->id], [$second->creator_type, $second->creator_id]);
    }

    public function test_a_task_with_no_title_is_refused(): void
    {
        $untitled = new CreateTaskCommand(title: '', brief: 'A brief', projectId: TestProjectFactory::local()->id);
        $withoutTitle = fn () => $this->journal->asOwner($untitled);

        $this->assertThrows($withoutTitle, CommandInputInvalid::class);
        $this->assertSame(0, Task::query()->count());
    }
}
