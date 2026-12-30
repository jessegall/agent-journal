<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Domains\PageMemory;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TaskPrioritySource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Dto\DecidedPriority;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskPriorityReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskPriorityReader::class)]
final class TaskPriorityReaderTest extends EngineTestCase
{
    private const string LINE = 'Decided elsewhere.';

    public function test_a_decided_priority_counts_and_the_own_number_is_kept(): void
    {
        $task = $this->taskOf(TaskPriority::Critical);

        $this->decide($task->id, TaskPriority::Normal);

        $found = Task::query()->findOrFail($task->id);

        $this->assertSame(TaskPriority::Normal->value, $found->priorityThatCounts());
        $this->assertSame(TaskPriority::Critical->value, $found->priority);
    }

    public function test_a_priority_is_refused_while_another_domain_decides_it(): void
    {
        $task = $this->taskOf(TaskPriority::High);

        $this->decide($task->id, TaskPriority::Normal);

        $data = UpdateTaskData::new(priority: TaskPriority::Low->value);

        $this->assertThrows(fn () => $this->dispatch(new UpdateTaskCommand($task->id, $data)), TaskRefused::class);
        $this->assertSame(TaskPriority::High->value, Task::query()->findOrFail($task->id)->priority);
    }

    public function test_a_task_nobody_decides_for_takes_a_priority(): void
    {
        $task = $this->taskOf(TaskPriority::High);
        $other = $this->taskOf(TaskPriority::High);

        $this->decide($other->id, TaskPriority::Normal);

        $data = UpdateTaskData::new(priority: TaskPriority::Low->value);

        $this->assertSame(TaskPriority::Low->value, $this->dispatch(new UpdateTaskCommand($task->id, $data))->priority);
    }

    public function test_the_page_shows_the_decided_priority_locked_with_a_link_to_what_decides_it(): void
    {
        $task = $this->taskOf(TaskPriority::Critical);

        $this->decide($task->id, TaskPriority::Normal);

        $props = $this->get("/tasks/{$task->id}")->viewData('page')['props'];
        $reader = $props['reader'];

        $this->assertCount(1, $props['recordSettings']);
        $this->assertSame(__('tasks.priority.label.normal'), $reader['pills'][0]['value']);
        $this->assertSame('lock', $reader['pills'][0]['icon']);
        $this->assertStringContainsString('/decider', $reader['pills'][0]['actions'][0]['href']);
    }

    public function test_tasks_are_ordered_by_the_priority_that_counts(): void
    {
        $decided = $this->taskOf(TaskPriority::Critical);
        $high = $this->taskOf(TaskPriority::High);

        $this->decide($decided->id, TaskPriority::Normal);

        $tasks = Task::query()->nextFirst()->limit(10)->get();
        $ordered = $this->app->make(TaskPriorityReader::class)->mostUrgentFirst($tasks);

        $this->assertSame([$high->id, $decided->id], $ordered->pluck('id')->all());
    }

    /**
     * An open task with the priority.
     */
    private function taskOf(TaskPriority $priority): TaskResource
    {
        $this->actor();

        $data = CreateTaskData::new(title: 'Fix the socket', priority: $priority->value);

        return $this->dispatch(new CreateTaskCommand($data));
    }

    /**
     * Has another domain decide the priority of the task.
     */
    private function decide(string $taskId, TaskPriority $priority): void
    {
        $decided = new DecidedPriority($priority->value, self::LINE, 'Decider 1', url('/decider'));

        $source = $this->createStub(TaskPrioritySource::class);

        $source->method('prioritiesOf')->willReturnCallback(
            static fn (array $ids): array => in_array($taskId, $ids, true) ? [$taskId => $decided] : [],
        );

        $this->app->instance(TaskPrioritySource::class, $source);

        $extension = new JournalClass(TaskPrioritySource::class, JournalClass::ENGINE);
        $journal = $this->createStub(Journal::class);

        $journal->method('extensions')->willReturn(new ClassSelection([$extension]));

        $reader = new TaskPriorityReader($journal, $this->app->make(PageMemory::class));

        $this->app->instance(TaskPriorityReader::class, $reader);
    }
}
