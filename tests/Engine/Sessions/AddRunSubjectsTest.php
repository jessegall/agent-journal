<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunSubject;
use App\Engine\Shell\Dto\CreateProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\CountsRowsRead;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;

#[TestSubject(AddRunSubjectsCommand::class)]
final class AddRunSubjectsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use CountsRowsRead;

    public function test_a_turn_counts_once_for_everything_that_reached_it_and_first_for_what_it_began_with(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');
        $began = $run->subject;

        foreach (['another chat', $began, 'another chat'] as $subject) {
            $this->dispatch(new AddRunSubjectsCommand($run->id, [$subject]));
        }

        $this->assertSame([$began, 'another chat'], $run->refresh()->subjects());
    }

    public function test_five_hundred_subjects_take_as_many_queries_as_one(): void
    {
        $one = $this->workInRun($this->actor(), 'chat');
        $many = $this->workInRun($this->actor(), 'another chat');
        $subjects = array_map(static fn (int $number): string => "chat {$number}", range(1, 500));

        $alone = $this->queriesOn('driver_run_subjects', fn () => $this->dispatch(
            new AddRunSubjectsCommand($one->id, ['chat 1']),
        ));
        $together = $this->queriesOn('driver_run_subjects', fn () => $this->dispatch(
            new AddRunSubjectsCommand($many->id, $subjects),
        ));

        $this->assertSameSize($alone, $together);
        $this->assertSame([$many->subject, ...$subjects], $many->refresh()->subjects());
    }

    public function test_a_run_goes_on_with_more_subjects_than_one_query_gives_back(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');
        $subjects = array_map(static fn (int $number): string => "chat {$number}", range(1, 600));

        foreach (array_chunk($subjects, 300) as $some) {
            $this->dispatch(new AddRunSubjectsCommand($run->id, $some));
        }

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['one more chat']));

        $this->assertSame([$run->subject, ...$subjects, 'one more chat'], $run->refresh()->subjects());
    }

    #[WritesRecords('another worker changes the run on a connection of its own, as the batches of hooks do')]
    public function test_a_subject_goes_in_at_once_while_another_worker_holds_the_row_of_the_run(): void
    {
        $this->besideAnotherWorker(function (Connection $other): void {
            $run = $this->workInRun($this->actor(), 'chat');
            $other->beginTransaction();
            $other->table('driver_runs')->where('id', $run->id)->update(['is_in_turn' => false]);
            DB::statement("set lock_timeout = '2s'");

            DB::listen(static function (QueryExecuted $query) use ($other): void {
                if (str_starts_with($query->sql, 'insert into "driver_run_subjects"') && $other->transactionLevel() > 0) {
                    $other->commit();
                }
            });

            $this->dispatch(new AddRunSubjectsCommand($run->id, ['my chat']));

            $this->assertSame(0, $other->transactionLevel());
            $this->assertSame([$run->subject, 'my chat'], $run->refresh()->subjects());
            DB::statement('set lock_timeout = 0');
        });
    }

    public function test_a_subject_that_is_there_already_writes_nothing(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));

        DB::enableQueryLog();

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));
        $this->dispatch(new AddRunSubjectsCommand($run->id, [$run->subject]));

        $this->assertSame([], preg_grep('/^(insert|update|delete)/', array_column(DB::getQueryLog(), 'query')));
    }

    #[WritesRecords('a run made with a subject by the version before, which only wrote the column')]
    public function test_what_a_run_was_made_with_and_what_was_added_since_count_together(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');

        DriverRun::query()->whereKey($run->id)->update(['added_subjects' => ['an older chat']]);

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));

        $this->assertSame([$run->subject, 'an older chat', 'another chat'], $run->refresh()->subjects());
    }

    #[WritesRecords('processes of an earlier turn and in each status, which take a driver and a machine to make')]
    public function test_what_reaches_a_turn_counts_for_the_processes_it_started_and_not_for_those_of_an_earlier_turn(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');
        $currentTurn = (string) Str::ulid();
        $outsideTurn = (string) Str::ulid();

        DriverRun::query()->whereKey($run->id)->update([
            'type' => DriverRunType::Terminal,
            'current_turn_id' => $currentTurn,
        ]);

        $running = $this->processIn($run, $currentTurn, ProcessStatus::Running);
        $waiting = $this->processIn($run, $currentTurn, ProcessStatus::Queued);
        $outside = $this->processIn($run, $outsideTurn, ProcessStatus::Running);
        $ended = $this->processIn($run, $currentTurn, ProcessStatus::Finished);

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));

        $this->assertSame(['another chat'], $running->refresh()->addedSubjects());
        $this->assertSame(['another chat'], $waiting->refresh()->addedSubjects());
        $this->assertSame([], $outside->refresh()->addedSubjects());
        $this->assertSame([], $ended->refresh()->addedSubjects());
    }

    #[WritesRecords('more ended processes than the test has time to run')]
    public function test_finding_what_a_turn_started_reads_no_ended_process(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');
        $turnId = (string) Str::ulid();

        DriverRun::query()->whereKey($run->id)->update([
            'type' => DriverRunType::Terminal,
            'current_turn_id' => $turnId,
        ]);

        $ended = $this->processIn($run, $turnId, ProcessStatus::Finished);
        $this->processIn($run, $turnId, ProcessStatus::Running);

        DB::statement(<<<'SQL'
            insert into processes
            select copy.* from processes, generate_series(1, 5000) as n,
                jsonb_populate_record(processes, jsonb_build_object(
                    'id', lpad(n::text, 26, '0'), 'tool_call_id', 'copy-' || n, 'number', 100 + n
                )) as copy
            where processes.id = ?
            SQL, [$ended->id]);
        DB::statement('analyze processes');

        $find = Process::query()->pendingInTurnOf($run->refresh())->orderBy('id')->toBase();

        // The one that runs, found in the index of those that may still do work and then fetched by its id, and the one
        // run there is.
        $this->assertLessThanOrEqual(3, $this->rowsReadBy($find->toSql(), $find->getBindings()));
    }

    /**
     * Does the work outside the transaction of the test, beside a second connection, and has the database made again.
     *
     * @param  Closure(Connection): void  $work
     */
    private function besideAnotherWorker(Closure $work): void
    {
        HookDatabase::invalidateMigrationDigest(DB::connection());
        DB::commit();

        try {
            $other = DB::connectUsing('other_worker', DB::connection()->getConfig());

            $work($other);

            $other->disconnect();
        } finally {
            DriverRunSubject::flushEventListeners();
            RefreshDatabaseState::$migrated = false;
            DB::beginTransaction();
        }
    }

    /**
     * A process of the run, as the turn left it.
     */
    #[WritesRecords('processes of another turn and in each status, which take a machine to make')]
    private function processIn(DriverRun $run, string $turnId, ProcessStatus $status): Process
    {
        return $this->seedAsCommand(function () use ($run, $turnId, $status): Process {
            $data = new CreateProcessData((string) Str::ulid(), 'git fetch');
            $process = Process::create($this->current()->actor(), $run, $data);

            Process::query()->whereKey($process->id)->update(['turn_id' => $turnId, 'status' => $status]);

            return $process;
        });
    }
}
