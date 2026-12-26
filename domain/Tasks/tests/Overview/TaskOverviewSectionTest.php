<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Dto\OverviewText;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Overview\TaskOverviewSection;
use Domain\Tasks\Resources\TaskResource;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(TaskOverviewSection::class)]
final class TaskOverviewSectionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_an_agent_reads_its_own_tasks_and_what_there_is_around_it(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();

        $started = $this->taskOf($parent, 'Fix the socket');
        $free = $this->taskOf($user, 'Write the docs');

        $this->taskOf($child, 'Read the routes');
        $this->taskOf($user, 'Buy a domain');

        $this->dispatch(new UpdateTaskCommand($started->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        Task::query()->whereKey($free->id)->update([
            'holder_actor_id' => null,
            'holding' => TaskHolding::Anyone,
        ]);

        $ofParent = $this->linesFor($parent);
        $ofChild = $this->linesFor($child);

        $this->assertStringNotContainsString('Fix the socket', $ofParent);
        $this->assertStringContainsString('Your subagents still have one task', $ofParent);
        $this->assertStringContainsString('Nobody has one open task', $ofParent);
        $this->assertStringNotContainsString('Read the routes', $ofParent);
        $this->assertStringNotContainsString('Buy a domain', $ofParent);
        $this->assertStringNotContainsString('Read the routes', $ofChild);
        $this->assertStringContainsString("The agent that started you works on task {$started->number}", $ofChild);
        $this->assertStringNotContainsString('Your subagents', $ofChild);
    }

    private function linesFor(Actor $actor): string
    {
        return OverviewText::of($this->app->make(TaskOverviewSection::class), $actor)->text();
    }

    private function taskOf(Actor $actor, string $title): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: $title));

        return $this->asActor($actor, fn (): TaskResource => $this->dispatch($command));
    }
}
