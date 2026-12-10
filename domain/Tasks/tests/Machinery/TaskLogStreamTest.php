<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Machinery;

use Carbon\CarbonImmutable;
use Domain\Tasks\Http\Support\TaskLogStream;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A page of a task's activity takes entries newest first by time then id across history and log, and moves only the
 * position of a source that showed an entry.
 */
#[TestsMachinery(TaskLogStream::class)]
final class TaskLogStreamTest extends TestCase
{
    use RefreshHookDatabase;

    private const string LATER_ID = '01ZZZZZZZZZZZZZZZZZZZZZZZZ';

    private const string EARLIER_ID = '01AAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_entries_at_the_same_time_leave_in_id_order_and_only_a_source_that_showed_moves(): void
    {
        $this->journal->owner()->signedStart('Worker');
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class);
        $tasks->task('Ship the dock')->startRun('Ship the dock', 'Worker');
        $task = $tasks->taskCalled('Ship the dock');
        $run = $tasks->currentRunOf('Ship the dock');
        $tie = CarbonImmutable::parse('2026-01-01 12:00:00');

        // Twenty-nine history entries newer than the tie fill the page up to its last place.
        for ($sequence = 19; $sequence <= 47; $sequence++) {
            $this->history($task, $sequence, $tie->addMinutes($sequence));
        }
        $this->history($task, 18, $tie, self::LATER_ID);
        $this->log($task, $run->id, 41, $tie, self::EARLIER_ID);
        $this->log($task, $run->id, 40, $tie->subMinute());
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $page = $this->app->make(TaskLogStream::class)->page($task->id, '');

        $this->assertCount(30, $page->entries);
        $this->assertSame(self::LATER_ID, $page->entries[0]->id);
        $this->assertSame("{$task->id}:18,n", $page->olderBefore);
    }

    private function history(Task $task, int $sequence, CarbonImmutable $at, string|null $id = null): void
    {
        DB::table('task_history')->insert([
            'id' => $id ?? $this->idOf($sequence),
            'task_id' => $task->id,
            'task_run_id' => null,
            'run_number' => null,
            'actor_type' => $this->journal->ownerUser()->actorType(),
            'actor_id' => $this->journal->ownerUser()->actorId(),
            'from_state' => 'open',
            'to_state' => 'open',
            'text' => null,
            'sequence' => $sequence,
            'created_at' => $at,
        ]);
    }

    private function log(Task $task, string $runId, int $sequence, CarbonImmutable $at, string|null $id = null): void
    {
        DB::table('task_log_entries')->insert([
            'id' => $id ?? $this->idOf($sequence),
            'task_id' => $task->id,
            'task_run_id' => $runId,
            'run_number' => 1,
            'actor_type' => $this->journal->ownerUser()->actorType(),
            'actor_id' => $this->journal->ownerUser()->actorId(),
            'text' => "line {$sequence}",
            'sequence' => $sequence,
            'created_at' => $at,
        ]);
    }

    private function idOf(int $sequence): string
    {
        return '01'.str_pad((string) $sequence, 24, '0', STR_PAD_LEFT);
    }
}
