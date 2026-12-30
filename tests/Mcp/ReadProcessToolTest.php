<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadProcessTool;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(ReadProcessTool::class)]
final class ReadProcessToolTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;

    public function test_a_running_process_is_read_by_its_last_lines(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->recordStart($process);

        $this->writeOutput($process, "first\nsecond\nthird\n");

        JournalServer::tool(ReadProcessTool::class, [
            'process' => "process {$process->number->get()}",
            'lines' => 2,
        ])
            ->assertHasNoErrors()
            ->assertSee(ProcessStatus::Running->value)
            ->assertSee('third')
            ->assertDontSee('first');
    }

    #[TestWith([0, 'core.engine.shell.process_observation.passed'])]
    #[TestWith([7, 'core.engine.shell.process_observation.failed'])]
    public function test_a_process_that_ended_gives_its_result_its_code_and_its_output(int $code, string $label): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->writeOutput($process, 'one-failed');

        $this->dispatch(
            new RecordShellSegmentSignalCommand(
                $process->id,
                RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, 1.0, $code),
            ),
        );

        $this->writeOutput($process, '');

        $this->assertSame($code, Process::query()->findOrFail($process->id)->exit_code->get());

        JournalServer::tool(ReadProcessTool::class, ['process' => $process->id])
            ->assertHasNoErrors()
            ->assertSee(ProcessStatus::Finished->value)
            ->assertSee(__($label))
            ->assertSee('one-failed');
    }

    public function test_a_process_says_that_it_starts_or_is_being_stopped_and_who_stopped_it(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();
        $read = fn () => JournalServer::tool(ReadProcessTool::class, ['process' => $process->id]);

        $read()->assertHasNoErrors()->assertSee('"status":"starting"');

        $this->recordStart($process);

        $read()->assertHasNoErrors()->assertSee('"status":"running"');

        $stopper = $this->newActor();

        $this->asActor($stopper, fn () => $this->dispatch(new StopProcessCommand($process->id)));

        $read()->assertHasNoErrors()->assertSee('"status":"stopping"');

        $this->recordEnd($process);

        $stopperName = $this->domain(ActorNameReader::class)->nameOf($stopper->actorId());
        $label = __('core.engine.shell.stop_reason.requested', ['name' => $stopperName]);

        $read()->assertHasNoErrors()->assertSee('"status":"stopped"')->assertSee($label);
    }

    public function test_the_access_check_and_the_answer_use_one_read_of_the_process(): void
    {
        $this->workingAgent();

        $process = $this->startProcess('npm test');

        $this->recordStart($process);

        $this->writeOutput($process, 'all green');

        $number = Process::query()->findOrFail($process->id)->number->get();

        foreach ([$process->id, $number] as $reference) {
            $queries = $this->queriesOn('processes', static fn () => JournalServer::tool(
                ReadProcessTool::class,
                [
                    'process' => $reference,
                    'all' => true,
                ],
            )->assertHasNoErrors()->assertSee('all green'));

            $reads = array_filter($queries, static fn (string $query): bool => str_contains($query, ' as output'));

            $this->assertCount(1, $reads);
            $this->assertStringContainsString('right(output, 32768) as output', array_first($reads));
        }
    }

    public function test_a_process_that_is_gone_is_answered_in_words(): void
    {
        $this->workingAgent();

        JournalServer::tool(ReadProcessTool::class, ['process' => 987_654])
            ->assertHasErrors([RecordMissing::of(Process::class)->getMessage()]);
    }

    public function test_it_reads_queue_place_and_running_time(): void
    {
        $this->workingAgent();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $running = $this->startProcess();

        $this->recordStart($running);

        $this->startProcess();

        $queued = $this->startProcess();

        $this->travel(1)->minute();

        JournalServer::tool(ReadProcessTool::class, ['process' => $queued->id])
            ->assertHasNoErrors()
            ->assertSee(__('core.engine.shell.process_observation.queued', ['place' => '2nd']));

        $time = __('core.engine.shell.process_observation.minutes', ['minutes' => 1]);

        JournalServer::tool(ReadProcessTool::class, ['process' => $running->id])
            ->assertHasNoErrors()
            ->assertSee(__('core.engine.shell.process_observation.running', ['time' => $time]));
    }

    public function test_a_process_in_the_line_says_what_runs_and_one_that_runs_does_not(): void
    {
        $actorId = $this->workingAgent();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $running = $this->startProcess();

        $this->recordStart($running);

        $queued = $this->startProcess();

        $this->travel(7)->minutes();

        $holder = __('core.engine.shell.queue_slot_holder.label', [
            'agent' => $this->domain(ActorNameReader::class)->nameOf($actorId),
            'name' => 'tests',
            'process' => $running->number->get(),
            'minutes' => 7,
        ]);

        JournalServer::tool(ReadProcessTool::class, ['process' => $queued->id])->assertSee($holder);
        JournalServer::tool(ReadProcessTool::class, ['process' => $running->id])->assertDontSee('runningNow');
    }

    public function test_the_answer_holds_only_how_far_the_process_is_and_what_it_printed(): void
    {
        $this->workingAgent();

        $process = $this->startProcess('npm run long-command');

        $this->recordStart($process);

        $this->writeOutput($process, implode("\n", array_map(static fn (int $line): string => "line-{$line}.", range(1, 61))));

        JournalServer::tool(ReadProcessTool::class, ['process' => $process->id])
            ->assertHasNoErrors()
            ->assertSee(['"number"', '"statusLabel"', 'line-2.', 'line-61.'])
            ->assertDontSee(['long-command', 'workingFolder', 'createdAt', 'null', 'line-1.']);
    }

    public function test_read_again_it_gives_only_the_new_lines_and_says_how_many_the_agent_had(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->recordStart($process);

        $this->writeOutput($process, "first\nsecond\n");

        $read = static fn (array $more = []) => JournalServer::tool(
            ReadProcessTool::class,
            [
                'process' => $process->id,
                ...$more,
            ],
        )->assertHasNoErrors();

        $read()->assertSee(['first', 'second']);

        $read()
            ->assertSee(__('core.mcp.tools.read_process.note.nothing_new', ['had' => 2]))
            ->assertDontSee(['first', 'second']);

        $this->writeOutput($process, "first\nsecond\nthird\n");

        $read()
            ->assertSee(__('core.mcp.tools.read_process.note.new', [
                'had' => 2,
                'new' => 1,
            ]))
            ->assertSee('third')
            ->assertDontSee('first');

        $read(['all' => true])->assertSee(['first', 'second', 'third']);
    }

    public function test_after_a_compaction_it_is_given_whole_again(): void
    {
        $actorId = $this->workingAgent();

        $process = $this->startProcess();

        $this->recordStart($process);

        $this->writeOutput($process, "first\nsecond\n");

        $read = static fn () => JournalServer::tool(ReadProcessTool::class, ['process' => $process->id])
            ->assertHasNoErrors();

        $read()->assertSee('first');

        $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType(HookType::SessionStarted)));

        $read()->assertSee(['first', 'second'])->assertDontSee('"note"');
    }

    public function test_while_a_native_child_works_it_is_given_whole(): void
    {
        $actorId = $this->workingAgent();
        $runId = DriverRun::query()->forActors([$actorId])->sole()->id;

        $process = $this->startProcess();

        $this->recordStart($process);

        $this->writeOutput($process, "first\nsecond\n");

        $read = static fn () => JournalServer::tool(ReadProcessTool::class, ['process' => $process->id])
            ->assertHasNoErrors();

        $read()->assertSee('first');

        $call = new HookCall(
            HookType::NativeStarted->value,
            [
                'hook_event_name' => HookType::NativeStarted->value,
                'agent_id' => 'a63b',
                'session_id' => 'session-1',
            ],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $read()->assertSee(['first', 'second'])->assertDontSee('"note"');
    }

    public function test_a_failed_test_run_gives_its_failures_before_its_last_lines(): void
    {
        $this->workingAgent();

        $data = CreateBackgroundProcessData::new('tests', 'npm test', ProcessType::Test);
        $process = $this->dispatch(new CreateBackgroundProcessCommand($data));

        $printed = [
            '1) a drawer test failed here',
            ...array_map(static fn (int $line): string => "tail-{$line}.", range(1, 30)),
        ];

        $this->writeOutput($process, implode("\n", $printed));

        $endedData = RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, 1.0, 1);

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $endedData));

        JournalServer::tool(ReadProcessTool::class, ['process' => $process->id])
            ->assertHasNoErrors()
            ->assertSee(['"failures":"1) a drawer test failed here', 'tail-30.', 'tail-11.'])
            ->assertDontSee('tail-10.');
    }

    public function test_more_lines_than_there_are_is_said(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->recordStart($process);

        $this->writeOutput($process, "first\nsecond\n");

        JournalServer::tool(ReadProcessTool::class, [
            'process' => $process->id,
            'lines' => 500,
        ])
            ->assertHasNoErrors()
            ->assertSee(__('core.mcp.tools.read_process.note.all_there_is', ['count' => 2]));
    }

    /**
     * Records the start of the process, as its container does once the command runs.
     */
    private function recordStart(ProcessResource $process): void
    {
        $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp());

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $data));
    }
}
