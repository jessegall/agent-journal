<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Overview\OverviewReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Overview\TaskInFocusSection;
use Domain\Tasks\Overview\TaskOverviewSection;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskFocusReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskInFocusSection::class)]
final class TaskInFocusSectionTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_the_task_started_last_comes_whole_also_after_a_log_line_on_the_one_before(): void
    {
        $agent = $this->agentActor();
        $first = $this->taskOf($agent, 'Paint the fence');
        $second = $this->taskOf($agent, 'Fix the gate');

        $this->taskOf($agent, 'Mow the lawn');
        $this->start($agent, $first);
        $this->travel(1)->minutes();
        $this->start($agent, $second);
        $this->log($agent, $second, 'The hinge is in.');
        $this->travel(1)->minutes();
        $this->log($agent, $first, 'One coat is on.');

        $lines = $this->app->make(TaskInFocusSection::class)->linesFor($agent);
        $other = array_pop($lines);

        $this->assertContains('title: Fix the gate', $lines);
        $this->assertContains('brief: Brief of Fix the gate', $lines);
        $this->assertStringContainsString('The hinge is in.', implode("\n", $lines));
        $this->assertStringNotContainsString('One coat is on.', implode("\n", $lines));
        $this->assertStringContainsString('Paint the fence', $other);
        $this->assertStringNotContainsString('Brief of', $other);
        $this->assertStringContainsString('Mow the lawn', $this->unfocusedTasksOf($agent));
    }

    public function test_with_no_task_started_the_next_one_to_do_comes_whole(): void
    {
        $agent = $this->agentActor();

        $this->assertSame([], $this->app->make(TaskInFocusSection::class)->linesFor($agent));

        $this->taskOf($agent, 'Paint the fence');

        $lines = $this->app->make(TaskInFocusSection::class)->linesFor($agent);

        $this->assertContains('brief: Brief of Paint the fence', $lines);
        $this->assertStringNotContainsString('Paint the fence', $this->unfocusedTasksOf($agent));
    }

    public function test_the_next_task_to_do_is_looked_for_only_when_none_is_started(): void
    {
        $agent = $this->agentActor();
        $first = $this->taskOf($agent, 'Paint the fence');
        $focus = $this->app->make(TaskFocusReader::class);
        $findFocus = static fn (): Option => $focus->focusOf($agent);

        $this->assertCount(2, $this->queriesOn('tasks', $findFocus));

        $this->start($agent, $first);

        $this->assertCount(1, $this->queriesOn('tasks', $findFocus));
    }

    public function test_one_overview_reads_the_started_tasks_once(): void
    {
        $agent = $this->agentActor();

        $this->start($agent, $this->taskOf($agent, 'Paint the fence'));
        $this->taskOf($agent, 'Mow the lawn');

        $queries = $this->queriesOn('tasks', fn () => $this->app->make(OverviewReader::class)->textsFor($agent));

        $this->assertCount(1, preg_grep('/started_at desc nulls last/', $queries));
    }

    private function log(Actor $agent, TaskResource $task, string $text): void
    {
        $command = new CreateTaskLogCommand($task->id, CreateTaskLogData::new($text));

        $this->asActor($agent, fn () => $this->dispatch($command));
    }

    private function unfocusedTasksOf(Actor $agent): string
    {
        return implode("\n", $this->app->make(TaskOverviewSection::class)->linesFor($agent));
    }

    private function taskOf(Actor $agent, string $title): TaskResource
    {
        $data = CreateTaskData::new(title: $title, brief: "Brief of {$title}");

        return $this->asActor($agent, fn (): TaskResource => $this->dispatch(new CreateTaskCommand($data)));
    }

    private function start(Actor $agent, TaskResource $task): void
    {
        $data = UpdateTaskData::fromTaskStatus(TaskStatus::Started);

        $this->asActor($agent, fn () => $this->dispatch(new UpdateTaskCommand($task->id, $data)));
    }
}
