<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandClassifier;
use App\Processes\Data\ExecutionContext;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\ShellDialect;
use App\Processes\ExecutionPlanner;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessEvent;
use App\Processes\Models\ProcessRun;
use App\Support\ActorReference;
use App\Support\Syntax\TreeParser;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ProcessOutputDisk;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestRunAdmissions;
use Tests\TestCase;

/**
 * process:run fetches its admission once and reports every part over the signed event channel; repeats change
 * nothing and a lost connection is made up from the host's spool.
 */
#[TestsMachinery(ExecutionPlanner::class)]
final class ProcessChannelTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        ProcessOutputDisk::fake();
        config(['journal.processes.runner' => true]);
        $this->start = $this->journal->signedStart('Main agent', 'agent');
        $this->journal->relayAgentCommands($this->start);
        $this->folder = sys_get_temp_dir().'/channel-'.bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    public function test_process_run_records_every_part_and_a_second_start_runs_nothing(): void
    {
        $run = $this->admit("printf '{\"part\":\"ended\"}' && echo done");

        $this->artisan('process:run', ['--admission' => $run->id])->expectsOutputToContain('done')->assertExitCode(0);
        $this->artisan(
            'process:run',
            ['--admission' => $run->id],
        )->expectsOutputToContain('already started')->assertExitCode(0);

        $parts = PartRun::query()->where('process_run_id', $run->id)->orderBy('syntax_node')->get();
        $this->assertCount(2, $parts);
        $this->assertSame(
            [LifecycleStatus::Ended, LifecycleStatus::Ended],
            $parts->map(fn (PartRun $part) => $part->lifecycle)->all(),
        );
        $this->assertSame(
            0,
            ProcessEvent::query()->where('process_run_id', $run->id)->where(
                'type',
                ProcessEvent::OPERATIONAL_ERROR,
            )->count(),
        );
    }

    public function test_a_builtin_that_prints_just_zero_keeps_that_byte(): void
    {
        $run = $this->admit('echo -n 0');

        $this->artisan('process:run', ['--admission' => $run->id])->assertExitCode(0);

        $part = PartRun::query()->where('process_run_id', $run->id)->sole();
        $this->assertSame(1, $part->committedLengthOf(OutputStream::Stdout));
    }

    private function admit(string $line): ProcessRun
    {
        $context = new ExecutionContext(ShellDialect::Bash, $this->folder, $this->folder);
        $tree = $this->app->make(TreeParser::class)->parse($line, ShellDialect::Bash);
        $plan = $this->app->make(ExecutionPlanner::class)->plan(
            $tree,
            $this->app->make(CommandClassifier::class)->classify($tree, $context),
        );

        return ProcessRun::create(
            ActorReference::ofClass(Agent::class, $this->start->agent->id),
            TestRunAdmissions::of(line: $line, plan: $plan, workingFolder: $this->folder),
        );
    }
}
