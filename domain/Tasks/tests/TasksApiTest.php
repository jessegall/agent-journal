<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TaskFilters;
use Domain\Tasks\TaskPlacesInLine;
use Domain\Tasks\TasksApi;
use Domain\Tasks\TaskWaitWords;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TasksApi::class)]
final class TasksApiTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_a_task_stands_in_the_line_of_its_agent_in_the_order_it_is_taken(): void
    {
        Queue::fake([HandOutTasks::class]);

        $agent = $this->agentActor();
        $low = $this->taskOf($agent, TaskPriority::Low);
        $high = $this->taskOf($agent, TaskPriority::High);
        $normal = $this->taskOf($agent);
        $taskId = $this->taskOf($agent);

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Cancelled)));

        $places = $this->placesOf($low, $high, $normal, $taskId);

        ksort($places);

        $expected = [
            $high => 1,
            $normal => 2,
            $low => 3,
        ];

        ksort($expected);

        $this->assertSame($expected, $places);
    }

    public function test_a_task_keeps_when_it_began_to_wait_and_when_it_ended(): void
    {
        Queue::fake([HandOutTasks::class]);

        $taskId = $this->taskOf($this->agentActor());

        $this->assertSame([false, false], $this->timesOf($taskId));

        $this->dispatch(new BlockTaskCommand($taskId, BlockTaskData::new('Waits for the key.')));

        $this->assertSame([true, false], $this->timesOf($taskId));

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Cancelled)));

        $this->assertSame([false, true], $this->timesOf($taskId));

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Open)));

        $this->assertSame([false, false], $this->timesOf($taskId));
    }

    public function test_why_a_task_waits_is_said_in_the_words_of_its_page(): void
    {
        Queue::fake([HandOutTasks::class]);

        $taskId = $this->taskOf($this->agentActor());

        $this->dispatch(new BlockTaskCommand($taskId, BlockTaskData::new('Later.', until: '2030-01-01T09:00:00+00:00')));

        $lines = Task::query()->findOrFail($taskId)->waitLines();
        $words = $this->wordsOf($taskId);

        $this->assertNotSame([], $lines);
        $this->assertSame(array_column($lines, 'text'), $words[$taskId]);
    }

    public function test_fifty_tasks_of_several_agents_take_the_queries_of_one(): void
    {
        Queue::fake([HandOutTasks::class]);

        $agents = [$this->agentActor(), $this->agentActor(), $this->agentActor()];
        $ids = [];

        for ($number = 0; $number < 50; $number++) {
            $ids[] = $this->taskOf($agents[$number % 3]);
        }

        $this->dispatch(new BlockTaskCommand($ids[3], BlockTaskData::new('Waits for the key.')));

        $onePlace = $this->tablesAskedBy(fn (): array => $this->placesOf($ids[0]));
        $fiftyPlaces = $this->tablesAskedBy(fn (): array => $this->placesOf(...$ids));
        // One blocked and one open task take every path the fifty take.
        $twoWords = $this->tablesAskedBy(fn (): array => $this->wordsOf($ids[3], $ids[4]));
        $fiftyWords = $this->tablesAskedBy(fn (): array => $this->wordsOf(...$ids));

        $this->assertSame($onePlace, $fiftyPlaces);
        $this->assertSame($twoWords, $fiftyWords);
        $this->assertCount(49, $this->placesOf(...$ids));
    }

    public function test_the_tasks_that_wait_for_a_user_are_told_apart_from_those_that_wait_for_a_task(): void
    {
        $agent = $this->agentActor();
        $forUserTaskId = $this->taskOf($agent);
        $forTaskTaskId = $this->taskOf($agent);
        $open = $this->taskOf($agent);

        $this->dispatch(new BlockTaskCommand($forUserTaskId, BlockTaskData::new('Waits for the key.')));

        $this->dispatch(new BlockTaskCommand($forTaskTaskId, BlockTaskData::new('Follows.', waitsFor: [
            "task:{$open}",
        ])));

        $filters = TaskFilters::all()->only($forUserTaskId, $forTaskTaskId, $open)->needingUser();
        $found = $this->domain(Contracts\TasksApi::class)->findMany($filters);

        $this->assertSame([$forUserTaskId], $found->pluck('id')->values()->all());
    }

    public function test_another_domain_changes_only_the_words_it_gives(): void
    {
        $agent = $this->agentActor();
        $taskId = $this->taskOf($agent, TaskPriority::High);
        $tasks = $this->domain(Contracts\TasksApi::class);
        $brief = new Some('Both departments agree first.');

        $this->asActor($agent, fn () => $tasks->change($taskId, brief: $brief));

        $task = $tasks->findOrFailById($taskId);

        $this->assertSame(
            ['Fix it', $brief->get(), TaskPriority::High->value],
            [$task->title, $task->brief->get(), $task->priority],
        );
    }

    public function test_another_domain_cancels_a_task_with_its_reason(): void
    {
        Queue::fake([HandOutTasks::class]);

        $agent = $this->agentActor();
        $taskId = $this->taskOf($agent);
        $tasks = $this->domain(Contracts\TasksApi::class);
        $reason = 'Finance was taken off the ticket.';

        $this->asActor($agent, fn () => $tasks->cancel($taskId, $reason));

        $task = Task::query()->findOrFail($taskId);

        $this->assertSame([TaskStatus::Cancelled, $reason], [$task->status, $task->outcome->get()]);
    }

    public function test_another_domain_completes_a_blocked_task_and_its_wait_goes_with_it(): void
    {
        Queue::fake([HandOutTasks::class]);

        $agent = $this->agentActor();
        $taskId = $this->taskOf($agent);
        $other = $this->taskOf($agent);
        $tasks = $this->domain(Contracts\TasksApi::class);
        $outcome = 'Every point was checked and met.';

        $this->dispatch(new BlockTaskCommand($taskId, BlockTaskData::new('Follows.', waitsFor: ["task:{$other}"])));
        $this->asActor($agent, fn () => $tasks->complete($taskId, $outcome));

        $task = Task::query()->findOrFail($taskId);

        $this->assertSame([TaskStatus::Completed, $outcome], [$task->status, $task->outcome->get()]);
        $this->assertSame(0, $task->waits()->count());
    }

    public function test_an_agent_that_may_not_work_on_a_task_does_not_complete_it(): void
    {
        Queue::fake([HandOutTasks::class]);

        $taskId = $this->taskOf($this->agentActor());
        $tasks = $this->domain(Contracts\TasksApi::class);
        $stranger = $this->agentActor();

        try {
            $this->asActor($stranger, fn () => $tasks->complete($taskId, 'Done.'));

            $this->fail('Another agent completed the task.');
        } catch (TaskRefused) {
            $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($taskId)->status);
        }
    }

    /**
     * @param  string  ...$ids
     * @return array<string, int>
     */
    private function placesOf(string ...$ids): array
    {
        $format = $this->app->make(TaskPlacesInLine::class);

        return $this->domain(Contracts\TasksApi::class)
            ->findMany(TaskFilters::all()->only(...$ids), $format)
            ->all();
    }

    /**
     * @param  string  ...$ids
     * @return array<string, list<string>>
     */
    private function wordsOf(string ...$ids): array
    {
        $format = $this->app->make(TaskWaitWords::class);

        return $this->domain(Contracts\TasksApi::class)
            ->findMany(TaskFilters::all()->only(...$ids), $format)
            ->all();
    }

    /**
     * Whether it has a time it waits since and a time it ended.
     *
     * @param  string  $taskId
     * @return array{bool, bool}
     */
    private function timesOf(string $taskId): array
    {
        $task = $this->domain(Contracts\TasksApi::class)->findOrFailById($taskId);

        return [$task->waitingSince->isDefined(), $task->endedAt->isDefined()];
    }

    /**
     * @param  Actor  $agent
     * @param  TaskPriority  $priority
     * @return string
     */
    private function taskOf(Actor $agent, TaskPriority $priority = TaskPriority::Normal): string
    {
        $data = CreateTaskData::new(title: 'Fix it', priority: $priority->value, project: 'none');

        return $this->asActor($agent, fn (): string => $this->dispatch(new CreateTaskCommand($data))->id);
    }
}
