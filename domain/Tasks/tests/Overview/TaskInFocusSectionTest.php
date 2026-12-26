<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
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
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(TaskInFocusSection::class)]
final class TaskInFocusSectionTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_started_task_changed_last_comes_whole_and_the_other_started_ones_by_their_title(): void
    {
        $agent = $this->agentActor();
        $first = $this->taskOf($agent, 'Paint the fence');
        $second = $this->taskOf($agent, 'Fix the gate');

        $this->taskOf($agent, 'Mow the lawn');
        $this->start($agent, $first);
        $this->travel(1)->minutes();
        $this->start($agent, $second);
        $this->asActor($agent, fn () => $this->dispatch(
            new CreateTaskLogCommand($second->id, CreateTaskLogData::new('The hinge is in.')),
        ));

        [$focus, $other] = $this->app->make(TaskInFocusSection::class)->linesFor($agent);
        $read = json_decode($focus, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['Fix the gate', 'Brief of Fix the gate'], [$read['title'], $read['brief']]);
        $this->assertSame('The hinge is in.', $read['logs'][0]['text']);
        $this->assertStringContainsString('Paint the fence', $other);
        $this->assertStringNotContainsString('Brief of', $other);
        $this->assertStringContainsString('Mow the lawn', $this->unfocusedTasksOf($agent));
    }

    public function test_with_no_task_started_the_next_one_to_do_comes_whole(): void
    {
        $agent = $this->agentActor();

        $this->assertSame([], $this->app->make(TaskInFocusSection::class)->linesFor($agent));

        $this->taskOf($agent, 'Paint the fence');

        [$focus] = $this->app->make(TaskInFocusSection::class)->linesFor($agent);

        $this->assertStringContainsString('Brief of Paint the fence', $focus);
        $this->assertStringNotContainsString('Paint the fence', $this->unfocusedTasksOf($agent));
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
