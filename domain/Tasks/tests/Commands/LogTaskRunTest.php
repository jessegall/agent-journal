<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Http\Enums\PageData;
use App\Http\Events\LiveValueInvalidated;
use App\Http\UserChannel;
use Domain\Tasks\Commands\LogTaskRun\LogTaskRunCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A task run's log keeps its lines against the run current when they were written, in order, and is read a bounded
 * page at a time in either direction.
 */
#[TestsCommand(LogTaskRunCommand::class)]
final class LogTaskRunTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'tasks',
        'task_runs',
        'task_history',
        'task_log_entries',
        'agents',
        'agent_sessions',
        'agent_stacks',
        'assignments',
        'shell_receipts',
        'number_groups',
        'inboxes',
        'inbox_members',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_lines_keep_their_run_and_order_and_page_in_both_directions(): void
    {
        $task = $this->tasks()->createTask('task');
        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $this->runCommand(new StartTaskCommand($task->id));

        foreach (range(1, 5) as $line) {
            $this->runCommand(new LogTaskRunCommand($task->id, 1, self::lineText($line)));
        }

        $log = Task::query()->findOrFail($task->id);
        $newest = $log->newestLogPage(2);
        $older = $log->logPageBefore((int) $newest->olderBefore, 2);
        $newer = $log->logPageAfter(3, 10);

        $this->assertSame([self::lineText(4), self::lineText(5)], self::texts($newest->lines));

        $this->assertSame([4, 5], [$newest->olderBefore, $newest->newerAfter]);

        $this->assertSame([self::lineText(2), self::lineText(3)], self::texts($older->lines));

        $this->assertSame([self::lineText(4), self::lineText(5)], self::texts($newer->lines));

        $actual = array_values(array_unique(array_map(
            fn (TaskLogLine $line) => $line->runNumber,
            $newest->lines,
        )));
        $this->assertSame([1], $actual);
    }

    public function test_a_logged_line_refreshes_the_tasks_list_and_views_for_the_owner(): void
    {
        $task = $this->tasks()->createTask('task');
        $ownerId = $this->journal->ownerUser()->id;
        $this->journal->actAsUserId($ownerId);
        $this->runCommand(new StartTaskCommand($task->id));
        Event::fake([LiveValueInvalidated::class]);

        $this->runCommand(new LogTaskRunCommand($task->id, 1, self::lineText(1)));

        Event::assertDispatched(
            LiveValueInvalidated::class,
            fn (LiveValueInvalidated $change) => $change->broadcastAs() === PageData::TasksList->eventName()
                && $change->broadcastOn()[0]->name === 'private-'.UserChannel::nameFor($ownerId),
        );
    }

    public function test_a_caller_without_the_current_run_cannot_log(): void
    {
        $task = $this->tasks()->createTask('task');
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->assertThrows(fn () => $this->runCommand(new LogTaskRunCommand($task->id, 1, 'No run yet.')));
        $taskLogEntry = TaskLogEntry::query()->where('task_id', $task->id)->count();
        $this->assertSame(0, $taskLogEntry);
    }

    /**
     * @param  list<TaskLogLine>  $lines
     * @return list<string>
     */
    private static function texts(array $lines): array
    {
        return array_map(fn (TaskLogLine $line) => $line->text, $lines);
    }

    private function runCommand(object $command): void
    {
        $this->app->make(CommandBus::class)->run($command);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }

    /**
     * The text of the numbered log line the test writes.
     */
    private static function lineText(int $number): string
    {
        return "Line {$number}.";
    }
}
