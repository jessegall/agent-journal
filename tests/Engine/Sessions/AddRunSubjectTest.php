<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Dto\CreateProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsRowsRead;
use Tests\Support\EngineTestCase;

#[TestSubject(AddRunSubjectCommand::class)]
final class AddRunSubjectTest extends EngineTestCase
{
    use CountsRowsRead;

    public function test_a_turn_counts_once_for_everything_that_reached_it_and_first_for_what_it_began_with(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');
        $began = $run->subject;

        foreach (['another chat', $began, 'another chat'] as $subject) {
            $this->dispatch(new AddRunSubjectCommand($run->id, $subject));
        }

        $this->assertSame([$began, 'another chat'], $run->refresh()->subjects());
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

        $this->dispatch(new AddRunSubjectCommand($run->id, 'another chat'));

        $this->assertSame(['another chat'], $running->refresh()->added_subjects);
        $this->assertSame(['another chat'], $waiting->refresh()->added_subjects);
        $this->assertSame([], $outside->refresh()->added_subjects);
        $this->assertSame([], $ended->refresh()->added_subjects);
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
