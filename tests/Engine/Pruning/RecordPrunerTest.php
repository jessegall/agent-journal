<?php

declare(strict_types=1);

namespace Tests\Engine\Pruning;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Pruning\RecordPruner;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\MoveProcessToBackground\MoveProcessToBackgroundCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use App\Engine\SystemLog\Models\SystemLogEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[EngineTest(RecordPruner::class)]
final class RecordPrunerTest extends EngineTestCase
{
    use PrunesRecords;

    public function test_nothing_is_deleted_while_no_table_holds_more_than_is_kept(): void
    {
        $this->actor();

        $this->dispatch(new EndDriverRunCommand($this->runWithCommand('ended')));

        $this->app->make(RecordPruner::class)();

        $this->assertDatabaseCount('driver_run_hook_calls', 1);
        $this->assertDatabaseCount('processes', 1);
    }

    #[WritesRecords('more requests than one batch deletes, which would take minutes to serve')]
    public function test_more_entries_than_one_batch_are_deleted_in_one_run(): void
    {
        $entries = array_map(static fn (int $number): array => [
            'id' => (string) Str::ulid(),
            'method' => 'GET',
            'path' => "/{$number}",
            'status' => 200,
            'duration_ms' => 1,
            'created_at' => now(),
        ], range(1, 1203));

        DB::table('request_log_entries')->insert($entries);

        $this->pruneKeeping(RequestLogEntry::KEPT, 2);

        $this->assertSame(['/1203', '/1202'], RequestLogEntry::query()->newestFirst()->pluck('path')->all());
    }

    public function test_only_the_newest_entries_of_the_system_log_are_kept(): void
    {
        foreach (['first', 'second', 'third'] as $message) {
            $data = RecordSystemLogEntryData::new(LogSeverity::Warning, $message);

            $this->dispatch(new RecordSystemLogEntryCommand($data));

            $this->travel(1)->seconds();
        }

        $this->pruneKeeping(SystemLogEntry::KEPT, 2);

        $this->assertSame(['third', 'second'], SystemLogEntry::query()->newestFirst()->pluck('message')->all());
    }

    public function test_the_commands_that_ended_last_are_kept_beside_those_that_still_run(): void
    {
        $this->actor();

        $processIds = [];

        foreach (['running', 'long', 'short'] as $token) {
            $runId = $this->runWithCommand($token);

            $processIds[$token] = Process::query()->where('run_id', $runId)->sole()->id;
        }

        foreach (['short', 'long'] as $token) {
            $this->travel(1)->seconds();

            $this->dispatch(new FinishProcessCommand($processIds[$token], FinishProcessData::new(0, 'done')));
        }

        $this->pruneKeeping(Process::KEPT, 1);

        $kept = Process::query()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$processIds['running'], $processIds['long']], $kept);
    }

    public function test_the_many_shell_lines_never_push_out_the_commands_with_a_name(): void
    {
        $this->actor();

        $processIds = [];

        foreach (['background', 'first', 'second', 'third'] as $token) {
            $process = Process::query()->where('run_id', $this->runWithCommand($token))->sole();
            $processIds[$token] = $process->id;

            if ($token === 'background') {
                $this->dispatch(new MoveProcessToBackgroundCommand($process->id));
            }

            $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(0, 'done')));

            $this->travel(1)->seconds();
        }

        $this->travel(1)->days();
        $this->pruneKeeping(Process::KEPT, 2);

        $kept = Process::query()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$processIds['background'], $processIds['third']], $kept);
    }

    public function test_a_command_with_a_number_is_kept_for_a_day(): void
    {
        $this->actor();

        foreach (['first', 'second'] as $token) {
            $process = Process::query()->where('run_id', $this->runWithCommand($token))->sole();

            $this->dispatch(new MoveProcessToBackgroundCommand($process->id));
            $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(0, 'done')));
        }

        $this->travel(23)->hours();
        $this->pruneKeeping(Process::KEPT, 1);
        $this->assertSame(2, Process::query()->count());

        $this->travel(1)->hours();
        $this->pruneKeeping(Process::KEPT, 1);
        $this->assertSame(1, Process::query()->count());
    }

    public function test_the_oldest_file_edits_of_a_run_that_goes_on_are_deleted_too(): void
    {
        $this->actor();

        $runId = $this->runWithCommand('terminal');

        foreach (['first.php', 'second.php', 'third.php'] as $path) {
            $change = new FileChangeData($path, FileChangeType::Update, 1, 0, []);

            $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new([$change])));

            $this->travel(1)->seconds();
        }

        $this->pruneKeeping(DriverRunFileChange::KEPT, 2);

        $kept = DB::table('driver_run_file_changes')->orderBy('id')->pluck('path')->all();

        $this->assertSame(['second.php', 'third.php'], $kept);
    }

    public function test_steps_of_ended_runs_beyond_the_newest_kept_go_after_a_day_and_those_of_a_run_that_goes_on_stay(): void
    {
        $this->actor();
        $older = $this->runWithCommand('older');
        $running = $this->runWithCommand('going-on');
        $newest = $this->runWithCommand('newest');

        $this->dispatch(new EndDriverRunCommand($older));
        $this->dispatch(new EndDriverRunCommand($newest));

        $this->travel(23)->hours();
        $this->pruneKeeping(DriverRunHookCall::KEPT, 1);
        $this->assertDatabaseCount('driver_run_hook_calls', 3);

        $this->travel(1)->hours();
        $this->pruneKeeping(DriverRunHookCall::KEPT, 1);

        $kept = DB::table('driver_run_hook_calls')->pluck('driver_run_id')->all();

        $this->assertEqualsCanonicalizing([$running, $newest], $kept);
    }

    #[WritesRecords('calls of two turns, while a test that serves no prompt has none')]
    public function test_a_run_that_goes_on_loses_old_steps_of_earlier_turns_and_keeps_its_turn_and_subagents(): void
    {
        $this->actor();
        $runId = $this->runWithCommand('terminal');

        foreach (['subagent', 'earlier', 'now'] as $token) {
            $call = new HookCall(
                'PreToolUse',
                [],
                ToolType::Shell,
                toolName: new Some('Bash'),
                shellCall: new Some(ShellCall::requested("call-{$token}", "echo {$token}")),
            );

            $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
        }

        $calls = DB::table('driver_run_hook_calls')->orderBy('number');
        $ids = $calls->pluck('id')->all();

        $pastTurn = ['turn_id' => '01JTURNAAAAAAAAAAAAAAAAAAA'];

        DB::table('driver_run_hook_calls')->whereIn('id', array_slice($ids, 0, 3))->update($pastTurn);
        DB::table('driver_run_hook_calls')->where('id', $ids[1])->update(['native_subagent_key' => 'child']);
        DB::table('driver_run_hook_calls')->where('id', $ids[3])->update(['turn_id' => '01JTURNBBBBBBBBBBBBBBBBBBB']);

        $this->travel(1)->days();
        $this->pruneKeeping(DriverRunHookCall::KEPT, 1);

        $kept = DB::table('driver_run_hook_calls')->orderBy('number')->pluck('id')->all();

        $this->assertSame([$ids[1], $ids[2], $ids[3]], $kept);
    }

    /**
     * A run in a chat of its own, in which the agent ran one command.
     */
    private function runWithCommand(string $token): string
    {
        $runId = $this->dispatch(new CreateDriverRunCommand(
            $this->current()->actor()->actorId(),
            "chat-{$token}",
            DriverRun::hashOf($token),
            StreamJsonDriver::class,
            DriverRunType::Turn,
            workingFolder: None::create(),
        ))->id;

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested("call-{$token}", "echo {$token}")),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        return $runId;
    }
}
