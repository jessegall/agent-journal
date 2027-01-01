<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\ListQuery;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ListQuery::class)]
final class ListQueryTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    #[WritesRecords('more task holders than a test has time to create')]
    public function test_task_tallies_count_every_holder_for_group_ranking(): void
    {
        $this->actor();
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Task', brief: 'Work')));

        DB::statement('set local session_replication_role = replica');
        DB::statement(<<<'SQL'
            insert into tasks
            select (jsonb_populate_record(null::tasks, to_jsonb(tasks) || jsonb_build_object(
                'id', lpad(n::text, 26, 'e'), 'number', 1000 + n, 'holder_actor_id', lpad(n::text, 26, 'f')
            ))).*
            from tasks, generate_series(1, 1200) as n where id = ?
            SQL, [$task->id]);
        DB::statement('set local session_replication_role = default');

        $list = new ListQuery(Task::query());
        $read = $this->recordsReadFrom('tasks', function () use ($list): void {
            $tallies = $list->tallies(['status', 'holder_actor_id'], static fn () => null);
            $this->assertCount(1201, $tallies);
            $this->assertSame(1201, array_sum(array_map(static fn ($tally): int => $tally->total, $tallies)));
        });

        $this->assertLessThan(4000, $read);
    }
}
