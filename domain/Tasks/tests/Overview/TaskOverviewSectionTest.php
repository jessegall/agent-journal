<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Overview;

use Carbon\CarbonImmutable;
use App\Engine\Sessions\Contracts\AgentSessionReader;
use App\Engine\Options\Some;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Dto\OverviewText;
use App\Engine\Overview\ShortList;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Overview\TaskOverviewSection;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CopiesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskOverviewSection::class)]
final class TaskOverviewSectionTest extends EngineTestCase
{
    use CopiesRecords;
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

        $this->dispatch(new AssignTaskCommand($free->id, AssignTaskData::new('anyone')));

        $ofParent = $this->linesFor($parent);
        $ofChild = $this->linesFor($child);

        $this->assertStringNotContainsString('Fix the socket', $ofParent);
        $this->assertStringContainsString(trans_choice('tasks.overview.of_started_agents', 1), $ofParent);
        $this->assertStringContainsString(trans_choice('tasks.overview.of_nobody', 1), $ofParent);
        $this->assertStringNotContainsString('Read the routes', $ofParent);
        $this->assertStringNotContainsString('Buy a domain', $ofParent);
        $this->assertStringNotContainsString('Read the routes', $ofChild);
        $this->assertStringContainsString(
            __('tasks.overview.of_parent', ['number' => $started->number, 'title' => 'Fix the socket']),
            $ofChild,
        );

        $this->assertStringNotContainsString(trans_choice('tasks.overview.of_started_agents', 1), $ofChild);
    }

    public function test_an_agent_back_from_another_program_reads_which_tasks_ended_meanwhile(): void
    {
        $this->actor();

        [$parent] = $this->assignedFamily();
        $task = $this->taskOf($parent, 'Fix the socket');
        $sessions = $this->createStub(AgentSessionReader::class);
        $sessions->method('isBackFromAnother')->willReturn(true);
        $sessions->method('lastTurnOn')->willReturn(new Some(CarbonImmutable::now()->subMinute()));
        $this->app->instance(AgentSessionReader::class, $sessions);

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));

        $line = __('tasks.overview.ended_elsewhere', [
            'number' => $task->number,
            'id' => $task->id,
            'status' => TaskStatus::Completed->value,
            'title' => 'Fix the socket',
        ]);

        $this->assertStringContainsString($line, $this->linesFor($parent));
    }

    public function test_the_first_tasks_of_the_agent_and_of_its_parent_are_named_and_the_others_counted(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $ofParent = $this->taskOf($parent, 'Fix the socket');
        $ofChild = $this->taskOf($child, 'Read the routes');
        $section = $this->app->make(TaskOverviewSection::class);

        $this->dispatch(new UpdateTaskCommand($ofParent->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
        $this->copyRecord('tasks', $ofParent->id, 4);
        // One more than the list holds, as the next task of an agent stands in focus.
        $this->copyRecord('tasks', $ofChild->id, ShortList::LIMIT);

        $leftOut = trans_choice('tasks.overview.left_out', 1);
        $leftOutOfParent = trans_choice('tasks.overview.of_parent_left_out', 1);

        $this->assertNotContains($leftOut, $section->linesFor($child));
        $this->assertNotContains($leftOutOfParent, $section->linesFor($child));

        $this->copyRecord('tasks', $ofParent->id, 1);
        $this->copyRecord('tasks', $ofChild->id, 1);

        $read = 0;

        Event::listen('eloquent.retrieved: '.Task::class, static function () use (&$read): void {
            $read++;
        });

        $this->assertContains($leftOut, $section->linesFor($child));
        $this->assertLessThanOrEqual(ShortList::LIMIT + 10, $read, 'Tasks that are only counted are read whole.');
        $this->assertContains($leftOutOfParent, $section->linesFor($child));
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
