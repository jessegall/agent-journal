<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Drivers\ShellCall;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Http\Live\LiveGroup;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedToolAnswer;

#[TestSubject(RecordHookCallCommand::class)]
final class RecordHookCallTest extends EngineTestCase
{
    public function test_a_call_is_kept_on_its_run_and_numbered_in_order(): void
    {
        $runId = $this->startRun();

        $this->recordEvents();

        $first = $this->record($runId, 'UserPromptSubmit');
        $second = $this->record($runId, 'Stop');

        $this->assertSame([1, 2], [$first->number, $second->number]);
        $this->assertSame(['UserPromptSubmit', 'Stop'], [$first->event, $second->event]);
        $this->assertRaisedTimes(HookCalled::class, 2);
    }

    public function test_a_turn_s_start_and_end_change_what_shows_of_the_agent(): void
    {
        $runId = $this->startRun();

        $this->recordEvents();

        $this->record($runId, 'UserPromptSubmit');
        $this->record($runId, 'Stop');

        $this->assertRaised(
            HookCalled::class,
            static fn (HookCalled $called): bool => $called->isStop()
                && in_array(LiveGroup::nameOf(DriverRunShownEvent::class), LiveGroup::namesOf($called), true),
        );
    }

    public function test_only_a_call_that_starts_or_ends_a_turn_changes_how_the_agent_stands(): void
    {
        $runId = $this->startRun();

        $this->recordEvents();

        foreach (['UserPromptSubmit', 'SubagentStart', 'Stop'] as $event) {
            $this->record($runId, $event);
        }

        foreach ([
            'UserPromptSubmit' => true,
            'SubagentStart' => false,
            'Stop' => true,
        ] as $event => $isExpected) {
            $this->assertRaised(
                HookCalled::class,
                static fn (HookCalled $called): bool => $called->event === $event
                    && $isExpected === in_array('DriverRunStateEvent', LiveGroup::namesOf($called), true),
            );
        }
    }

    public function test_a_tool_use_changes_what_shows_of_the_agent_only_when_it_begins_a_turn(): void
    {
        $runId = $this->startRun();

        $this->recordEvents();

        $this->record($runId, 'PostToolUse');

        $this->assertRaised(HookCalled::class, static fn (HookCalled $called): bool => $called->changesWhatShows);

        $this->recordEvents();

        $call = new HookCall(
            'PostToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->assertRaised(
            HookCalled::class,
            static fn (HookCalled $called): bool => ! $called->changesWhatShows
                && ! in_array(LiveGroup::nameOf(DriverRunShownEvent::class), LiveGroup::namesOf($called), true)
                && in_array(LiveGroup::nameOf(DriverRunEvent::class), LiveGroup::namesOf($called), true),
        );
    }

    public function test_the_event_of_a_call_that_may_hold_a_key_carries_nothing_of_it(): void
    {
        $runId = $this->startRun();

        $this->recordEvents();

        $call = new HookCall(
            'PostToolUse',
            ['tool_response' => 'a-hidden-key'],
            ToolType::Journal,
            toolName: new Some('mcp__journal__integrations_connect'),
            shellCall: None::create(),
            toolSummary: new Some('a-hidden-key'),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->assertRaised(
            HookCalled::class,
            static fn (HookCalled $called): bool => $called->toolName->isDefined()
                && $called->detail->isEmpty()
                && $called->response->isEmpty(),
        );
    }

    public function test_a_command_of_a_child_is_kept_as_a_call_and_starts_no_process_of_the_agent(): void
    {
        $runId = $this->startRun();

        foreach ([
            'call-1' => [],
            'call-2' => ['agent_id' => 'a63b'],
        ] as $toolCallId => $payload) {
            $call = new HookCall(
                'PreToolUse',
                $payload,
                ToolType::Shell,
                toolName: new Some('Bash'),
                shellCall: new Some(ShellCall::requested($toolCallId, "echo {$toolCallId}")),
            );

            $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
        }

        $this->assertDatabaseCount('driver_run_hook_calls', 2);
        $this->assertSame(['echo call-1'], Process::query()->pluck('command')->all());
    }

    public function test_a_run_keeps_the_newest_context_fill_its_calls_report(): void
    {
        $runId = $this->startRun();
        $actorId = DriverRun::query()->findOrFail($runId)->actor_id;

        $this->record($runId, 'UserPromptSubmit', ['journal_context_percent' => 42]);
        $this->record($runId, 'PreToolUse');

        $this->assertSame(42, $this->contextPercentOf($actorId)->get());

        $this->record($runId, 'Stop', ['journal_context_percent' => 57]);

        $this->assertSame(57, $this->contextPercentOf($actorId)->get());
    }

    public function test_a_compaction_forgets_the_context_fill_until_the_next_report(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);
        $actorId = DriverRun::query()->findOrFail($runId)->actor_id;

        $this->record($runId, 'PostToolUse', ['journal_context_percent' => 91]);

        $this->record($runId, 'SessionStart', [
            'source' => 'compact',
            'journal_context_percent' => 91,
        ]);

        $this->assertTrue($this->contextPercentOf($actorId)->isEmpty());

        $this->record($runId, 'PreToolUse', ['journal_context_percent' => 23]);

        $this->assertSame(23, $this->contextPercentOf($actorId)->get());
    }

    #[TestWith([DriverRunType::Turn, 1])]
    #[TestWith([DriverRunType::Terminal, 0])]
    public function test_the_context_of_a_turn_that_ended_counts_and_that_of_a_closed_terminal_does_not(
        DriverRunType $type,
        int $known,
    ): void {
        $runId = $this->startRun($type);
        $actorId = DriverRun::query()->findOrFail($runId)->actor_id;

        $this->record($runId, 'UserPromptSubmit', ['journal_context_percent' => 42]);
        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertCount($known, [...$this->contextPercentOf($actorId)]);
    }

    public function test_a_call_about_a_sensitive_journal_tool_keeps_nothing_of_what_it_carried(): void
    {
        $runId = $this->startRun();
        $payload = ['tool_input' => ['token' => 'ghp_sample']];

        $call = new HookCall(
            'PreToolUse',
            $payload,
            ToolType::Journal,
            toolName: new Some('mcp__journal__integrations_create'),
            shellCall: None::create(),
            toolSummary: Some::create('Connect ghp_sample'),
        );

        $kept = $this->dispatch(
            new RecordHookCallCommand(
                $runId,
                $call,
                new HookResponse(HookDecision::Deny, Some::create('The token ghp_sample is wrong')),
            ),
        );

        $this->assertSame([], $kept->payload);
        $this->assertTrue($kept->detail->isEmpty());
        $this->assertTrue($kept->refusal->isEmpty());
        $this->assertSame('PreToolUse', $kept->event);
    }

    public function test_a_call_about_any_other_journal_tool_keeps_what_it_carried(): void
    {
        $runId = $this->startRun();
        $payload = ['tool_input' => ['title' => 'Fix the socket']];

        $call = new HookCall(
            'PreToolUse',
            $payload,
            ToolType::Journal,
            toolName: new Some('mcp__journal__tasks_create'),
            shellCall: None::create(),
            toolSummary: Some::create('Fix the socket'),
        );

        $kept = $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->assertSame($payload, $kept->payload);
        $this->assertSame('Fix the socket', $kept->detail->get());
    }

    public function test_a_long_answer_of_a_tool_is_kept_as_the_start_of_its_text_and_a_short_one_whole(): void
    {
        $runId = $this->startRun();
        $limit = ObservedHookCall::KEPT_RESPONSE_CHARACTERS_LIMIT;
        $kept = [];

        foreach ([
            'long' => str_repeat('a', $limit * 3),
            'short' => 'done',
        ] as $toolCallId => $answer) {
            $call = new HookCall(
                'PostToolUse',
                [
                    'tool_use_id' => $toolCallId,
                    'tool_input' => ['file_path' => 'big.txt'],
                    'tool_response' => $answer,
                ],
                ToolType::Read,
                toolName: new Some('Read'),
                shellCall: None::create(),
            );

            $kept[$toolCallId] = $this->dispatch(
                new RecordHookCallCommand($runId, $call, HookResponse::neutral()),
            )->payload;
        }

        $this->assertSame(str_repeat('a', $limit), $kept['long']['tool_response']);
        $this->assertSame(['file_path' => 'big.txt'], $kept['long']['tool_input']);
        $this->assertSame('done', $kept['short']['tool_response']);
    }

    public function test_a_long_answer_of_a_server_is_kept_as_its_text_with_codex_too(): void
    {
        $limit = ObservedHookCall::KEPT_RESPONSE_CHARACTERS_LIMIT;

        $call = new HookCall(
            'PostToolUse',
            [
                'tool_use_id' => 'call-3',
                'tool_response' => RecordedToolAnswer::ofCodex(str_repeat('a', $limit * 3)),
            ],
            ToolType::Other,
            toolName: new Some('mcp__probe__note'),
        );

        $kept = $this->dispatch(new RecordHookCallCommand($this->startRun(), $call, HookResponse::neutral()));

        $this->assertSame(str_repeat('a', $limit), $kept->payload['tool_response']);
    }

    public function test_a_headless_run_is_one_turn(): void
    {
        $runId = $this->startRun();

        $first = $this->record($runId, 'UserPromptSubmit');
        $second = $this->record($runId, 'Stop');

        $this->assertSame([$runId, $runId], [$first->turnId->get(), $second->turnId->get()]);
    }

    public function test_a_terminal_turn_runs_from_a_prompt_until_a_stop_goes_through(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);
        $start = $this->record($runId, 'SessionStart');
        $prompt = $this->record($runId, 'UserPromptSubmit');
        $stop = $this->record($runId, 'Stop');
        $next = $this->record($runId, 'UserPromptSubmit');

        $this->assertSame($start->turnId->get(), $prompt->turnId->get());
        $this->assertSame($prompt->turnId->get(), $stop->turnId->get());
        $this->assertNotSame($stop->turnId->get(), $next->turnId->get());
    }

    public function test_a_next_terminal_turn_starts_without_the_other_subjects_of_the_one_before(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);

        $this->record($runId, 'UserPromptSubmit');
        $this->dispatch(new AddRunSubjectCommand($runId, 'another chat'));
        $this->record($runId, 'PreToolUse');

        $this->assertCount(2, DriverRun::query()->findOrFail($runId)->subjects());

        $this->record($runId, 'Stop');
        $this->record($runId, 'UserPromptSubmit');

        $this->assertCount(1, DriverRun::query()->findOrFail($runId)->subjects());
    }

    public function test_a_terminal_the_journal_wakes_goes_on_with_what_the_turn_before_counted_for(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);

        $this->record($runId, 'UserPromptSubmit');
        $this->dispatch(new AddRunSubjectCommand($runId, 'another chat'));

        $this->record($runId, 'Stop');
        $this->record($runId, 'UserPromptSubmit', ['prompt' => JournalPrompt::of('A process ended.')]);

        $this->assertCount(2, DriverRun::query()->findOrFail($runId)->subjects());
    }

    public function test_a_call_after_a_stop_that_went_through_opens_no_terminal_turn(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);

        $this->record($runId, 'UserPromptSubmit');

        $this->assertTrue(DriverRun::query()->findOrFail($runId)->turn()->isOpen());
        $this->assertTrue(DriverRun::query()->whereKey($runId)->inTurn()->exists());

        $this->record($runId, 'Stop');
        $this->recordPayload($runId, 'subagent stop');

        $this->assertFalse(DriverRun::query()->findOrFail($runId)->turn()->isOpen());
        $this->assertFalse(DriverRun::query()->whereKey($runId)->inTurn()->exists());
    }

    public function test_a_headless_run_is_one_turn_from_its_start_to_its_end(): void
    {
        $runId = $this->startRun(DriverRunType::Turn);
        $run = static fn (): DriverRun => DriverRun::query()->findOrFail($runId);

        $this->assertTrue($run()->turn()->isOpen());

        $this->record($runId, 'Stop');

        $this->assertTrue($run()->turn()->isOpen());
        $this->assertTrue(DriverRun::query()->whereKey($runId)->inTurn()->exists());

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertFalse($run()->turn()->isOpen());
    }

    public function test_the_end_of_a_session_ends_the_turn_and_is_no_finished_one(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);

        $this->record($runId, 'UserPromptSubmit');
        $this->record($runId, 'SessionEnd');

        $run = DriverRun::query()->findOrFail($runId);

        $this->assertFalse($run->turn()->isOpen());
        $this->assertTrue($run->turn()->isUnfinished());
    }

    #[TestWith(['clear', true])]
    #[TestWith(['resume', true])]
    #[TestWith(['other', false])]
    public function test_a_run_goes_on_when_its_program_only_switches_to_another_session(string $reason, bool $goesOn): void
    {
        $runId = $this->startRun(DriverRunType::Terminal, TerminalDriver::class);

        $this->record($runId, 'SessionEnd', ['reason' => $reason]);

        $this->assertSame($goesOn, DriverRun::query()->findOrFail($runId)->isActive());
    }

    public function test_a_call_recorded_late_belongs_to_the_turn_before_and_changes_nothing_of_the_run(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);

        $record = fn (string $id, string $event, int $percent): DriverRunHookCallResource => $this->dispatch(
            new RecordHookCallCommand(
                $runId,
                new HookCall($event, ['journal_context_percent' => $percent], ToolType::Other)->withHookId($id),
                HookResponse::neutral(),
            ),
        );

        $prompt = $record('01JAAAAAAAAAAAAAAAAAAAAAA1', 'UserPromptSubmit', 10);

        $record('01JAAAAAAAAAAAAAAAAAAAAAA3', 'Stop', 30);

        $late = $record('01JAAAAAAAAAAAAAAAAAAAAAA2', 'PostToolUse', 20);
        $run = DriverRun::query()->findOrFail($runId);

        $this->assertSame($prompt->turnId->get(), $late->turnId->get());
        $this->assertFalse($run->turn()->isOpen());
        $this->assertSame(30, $run->context_percent->get());
    }

    public function test_a_call_recorded_again_stays_as_it_is(): void
    {
        $runId = $this->startRun();
        $id = '01JAAAAAAAAAAAAAAAAAAAAAA1';

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested('call-1', 'echo one')),
        )->withHookId($id);

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->recordEvents();

        $again = $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->assertSame($id, $again->id);
        $this->assertSame(1, Process::query()->count());
        $this->assertRaisedTimes(HookCalled::class, 0);
    }

    public function test_a_stopped_terminal_turn_ends_at_once_and_the_next_prompt_starts_one_in_the_same_run(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);

        $this->record($runId, 'UserPromptSubmit');
        $this->recordEvents();

        $this->dispatch(new StopDriverRunCommand($runId));

        $stopped = DriverRun::query()->findOrFail($runId);

        $this->assertFalse($stopped->turn()->isOpen());

        $this->assertTrue($this->domain(DriverRunStore::class)->exists(
            DriverRunFilters::byActors($stopped->actor_id)->forSubjects($stopped->subject)->open(),
        ));

        $this->assertRaised(DriverRunStopRequested::class);

        $this->record($runId, 'UserPromptSubmit');

        $next = DriverRun::query()->findOrFail($runId);

        $this->assertTrue($next->turn()->isOpen());
        $this->assertFalse($next->is_stop_requested);
    }

    public function test_a_terminal_that_ends_its_session_raises_the_call_and_the_end_of_its_run_once_each(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal, TerminalDriver::class);

        $this->recordEvents();

        $this->record($runId, 'SessionEnd');

        $this->assertTrue(DriverRun::query()->findOrFail($runId)->is_ended);
        $this->assertRaisedTimes(HookCalled::class, 1);
        $this->assertRaisedTimes(DriverRunEnded::class, 1);
    }

    /**
     * @param  class-string<Driver>  $driver
     */
    #[TestWith([Codex\RelayDriver::class])]
    #[TestWith([Claude\RelayDriver::class])]
    public function test_a_child_that_waits_for_a_command_keeps_its_run_through_two_prompts(string $driver): void
    {
        $runId = $this->startRun(DriverRunType::Terminal, $driver);

        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

        $data = CreateBackgroundProcessData::new('tests', 'npm test');
        $process = $this->dispatch(new CreateBackgroundProcessCommand($data));

        $this->record($runId, 'UserPromptSubmit');

        $stop = $this->record($runId, 'Stop');
        $end = $this->record($runId, 'SessionEnd');

        $this->assertSame($stop->turnId->get(), $end->turnId->get());
        $this->assertFalse(DriverRun::query()->findOrFail($runId)->is_ended);

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(0, 'passed')));

        $next = $this->record($runId, 'UserPromptSubmit');

        $this->record($runId, 'Stop');
        $this->record($runId, 'SessionEnd');

        $this->assertNotSame($end->turnId->get(), $next->turnId->get());
        $this->assertTrue(DriverRun::query()->findOrFail($runId)->is_ended);
    }

    public function test_a_recorded_native_child_is_reported_in_order_under_one_key_at_its_start_and_stop(): void
    {
        $runId = $this->startRun(DriverRunType::Terminal);

        $this->recordEvents();

        $this->recordPayload($runId, 'subagent launch');
        $this->recordPayload($runId, 'subagent start');
        $this->recordPayload($runId, 'subagent stop');

        $key = hash('sha256', StreamJsonDriver::key().'|session-redacted|agent-redacted');

        $this->assertRaised(HookCalled::class, self::reportsStart(?, $key));
        $this->assertRaised(HookCalled::class, self::reportsStop(?, $key));
        $this->assertTrue(DriverRun::query()->findOrFail($runId)->turn()->isOpen());
    }

    /**
     * The id of a run of the test actor's driver.
     *
     * @param  DriverRunType  $type
     * @param  class-string<Driver>  $driver
     * @return string
     */
    private function startRun(
        DriverRunType $type = DriverRunType::Turn,
        string $driver = StreamJsonDriver::class,
    ): string {
        $actorId = $this->actor()->actorId();

        $command = new CreateDriverRunCommand(
            $actorId,
            'chat',
            DriverRun::hashOf('token'),
            $driver,
            $type,
            workingFolder: None::create(),
        );

        return $this->dispatch($command)->id;
    }

    /**
     * Records a hook call of the run with what its driver sent, and gives the kept call.
     *
     * @param  string  $runId
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return DriverRunHookCallResource
     */
    private function record(string $runId, string $event, array $payload = []): DriverRunHookCallResource
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        return $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    /**
     * Records the hook call Claude Code made, as recorded, on the run.
     */
    private function recordPayload(string $runId, string $name): void
    {
        $recording = json_decode(
            (string) file_get_contents(base_path('tests/Recordings/Hooks/claude-hooks.json')),
            true,
        );

        $call = new Claude\HookProtocol()->callOf($recording['payloads'][$name], None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    /**
     * Whether the hook call reports the start of the native child of the key.
     */
    private static function reportsStart(HookCalled $event, string $key): bool
    {
        $report = $event->native->filter(static fn (NativeSubagentData $child): bool => $child->key === $key);

        return $report->isDefined() && $report->get()->isStarted;
    }

    /**
     * Whether the hook call reports the stop of the native child of the key, its third report.
     */
    private static function reportsStop(HookCalled $event, string $key): bool
    {
        $report = $event->native->filter(static fn (NativeSubagentData $child): bool => $child->key === $key);

        return $report->isDefined() && $report->get()->sequence === 3;
    }

    /**
     * How full the context of the actor is, as its newest run reported it.
     *
     * @param  string  $actorId
     * @return Option<int>
     */
    private function contextPercentOf(string $actorId): Option
    {
        return $this->domain(DriverRunStore::class)
            ->findFirst(DriverRunFilters::byActors($actorId)->reportingContext())
            ->flatMap(static fn (DriverRunContract $run): Option => $run->contextPercent);
    }
}
