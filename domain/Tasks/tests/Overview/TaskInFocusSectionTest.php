<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Overview\OverviewReader;
use Carbon\CarbonImmutable;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CopiesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskInFocusSection::class)]
final class TaskInFocusSectionTest extends EngineTestCase
{
    use CopiesRecords;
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

    public function test_of_many_started_tasks_twenty_others_get_a_line_and_the_rest_are_counted(): void
    {
        $agent = $this->agentActor();
        $old = $this->startMany($agent, 21);

        $this->log($agent, $old, 'Still at it.');

        $lines = $this->app->make(TaskInFocusSection::class)->linesFor($agent);

        $this->assertContains('title: Task 21', $lines);
        $this->assertStringEndsWith(': Task 20', $lines[count($lines) - 20]);
        $this->assertStringEndsWith(': Task 1', $lines[count($lines) - 1]);
        $this->assertNotContains(trans_choice('tasks.overview.left_out', 1), $lines);

        $this->travel(1)->minutes();
        $this->start($agent, $this->taskOf($agent, 'Task 22'));
        $more = $this->app->make(TaskInFocusSection::class)->linesFor($agent);

        $this->assertContains('title: Task 22', $more);
        $this->assertStringEndsWith(': Task 21', $more[count($more) - 21]);
        $this->assertStringEndsWith(': Task 2', $more[count($more) - 2]);
        $this->assertSame(trans_choice('tasks.overview.left_out', 1), $more[count($more) - 1]);
    }

    public function test_more_started_tasks_than_one_query_reads_are_counted_and_not_read(): void
    {
        $agent = $this->agentActor();

        $this->startMany($agent, 2);
        $this->copyStartedTasks(499);

        $lines = $this->app->make(TaskInFocusSection::class)->linesFor($agent);

        $this->assertContains('title: Task 2', $lines);
        $this->assertSame(trans_choice('tasks.overview.left_out', 480), $lines[count($lines) - 1]);
        $this->assertCount(501, $this->app->make(TaskFocusReader::class)->startedBy($agent));
    }

    public function test_a_task_in_focus_with_more_log_lines_than_one_query_reads_comes_whole(): void
    {
        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Paint the fence');

        $this->start($agent, $task);
        $this->log($agent, $task, 'One coat is on.');
        $this->copyRecord('task_logs', (string) DB::table('task_logs')->value('id'), 499);
        $this->log($agent, $task, 'The paint is dry.');

        $lines = $this->app->make(TaskInFocusSection::class)->linesFor($agent);

        $this->assertStringContainsString('The paint is dry.', implode("\n", $lines));
    }

    /**
     * Starts that many tasks one minute after another, and gives the one started first.
     */
    private function startMany(Actor $agent, int $count): TaskResource
    {
        $tasks = [];

        foreach (range(1, $count) as $number) {
            $tasks[] = $task = $this->taskOf($agent, "Task {$number}");

            $this->start($agent, $task);
            $this->travel(1)->minutes();
        }

        return $tasks[0];
    }

    /**
     * Writes that many copies of the started task that was started first, each started before it.
     */
    #[WritesRecords('more started tasks than one query may read, which takes longer than a test has to make')]
    private function copyStartedTasks(int $count): void
    {
        $row = (array) DB::table('tasks')->orderBy('number')->first();

        foreach (range(1, $count) as $number) {
            DB::table('tasks')->insert([
                ...$row,
                'id' => strtolower((string) Str::ulid()),
                'number' => 1000 + $number,
                'started_at' => CarbonImmutable::now()->subDays(1)->subSeconds($number),
            ]);
        }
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
