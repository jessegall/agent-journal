<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Listeners\RecordShellCall;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(RecordShellCall::class)]
final class RecordShellCallTest extends EngineTestCase
{
    use MovesCommandsToBackground;

    private const string COMMAND = 'echo hello';

    private const string OUTPUT = "hello\n";

    public function test_the_upgrade_numbers_only_existing_background_processes_in_age_order(): void
    {
        $run = $this->workInRun($this->actor(), 'work');
        $shortId = $this->request($run->id, ['tool_use_id' => 'short']);
        $this->finish($run->id, ['tool_use_id' => 'short']);
        $first = $this->moveCommandToBackground($run->id, 'make first', 'first');
        $this->travel(1)->minute();
        $second = $this->moveCommandToBackground($run->id, 'make second', 'second');

        $path = base_path('app/Engine/Shell/migrations/2027_01_08_160000_number_background_processes.php');
        $migration = require $path;
        $migration->down();
        $migration->up();

        $this->assertTrue($this->processOf($run->id, $shortId)->number->isEmpty());
        $this->assertSame(1, $first->refresh()->number->get());
        $this->assertSame(2, $second->refresh()->number->get());

        $next = $this->moveCommandToBackground($run->id, 'make next', 'next');

        $this->assertSame(3, $next->number->get());
    }

    public function test_a_moved_command_is_named_by_its_description_or_else_by_the_command(): void
    {
        $runId = $this->workInRun($this->actor(), 'work')->id;
        $purpose = 'settings pages';

        $described = $this->moveCommandToBackground($runId, 'sh /tmp/a.sh', 'described', new Some($purpose));
        $bare = $this->moveCommandToBackground($runId, 'sh /tmp/b.sh', 'bare');

        $this->assertSame($purpose, $described->name->get());
        $this->assertSame('sh /tmp/b.sh', $bare->name->get());
    }

    public function test_a_shell_call_that_was_requested_is_running_until_its_tool_finishes(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $requestId = $this->request($runId, ['tool_use_id' => 'call-1']);

        $this->assertSame(ProcessStatus::Running, $this->processOf($runId, $requestId)->status);

        $this->finish($runId, ['tool_use_id' => 'call-1']);

        $process = $this->processOf($runId, $requestId);

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(self::OUTPUT, $process->output->get());
        $this->assertTrue($process->exit_code->isEmpty());
        $this->assertTrue($process->number->isEmpty());
    }

    public function test_a_shell_call_whose_end_was_never_reported_is_finished_when_the_turn_stops(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $requestId = $this->request($runId, ['tool_use_id' => 'call-1']);

        $stop = new HookCall('Stop', [], ToolType::Other, toolName: None::create(), shellCall: None::create(), toolSummary: None::create());
        $this->dispatch(
            new RecordHookCallCommand($runId, $stop->withHookId((string) Str::ulid()), HookResponse::neutral()),
        );

        $process = $this->processOf($runId, $requestId);

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(__('core.engine.shell.unreported_end'), $process->output->get());
    }

    public function test_a_shell_call_that_was_refused_after_the_journal_allowed_it_ends_with_the_next_hook(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $refusedId = $this->request($runId, ['tool_use_id' => 'call-1']);
        $runningId = $this->request($runId, ['tool_use_id' => 'call-2']);

        $next = new HookCall('PreToolUse', [], ToolType::Read)->withRefusedCalls(['call-1']);
        $recorded = $next->withHookId((string) Str::ulid());

        $this->dispatch(new RecordHookCallCommand($runId, $recorded, HookResponse::neutral()));

        $refused = $this->processOf($runId, $refusedId);

        $this->assertSame(ProcessStatus::Finished, $refused->status);
        $this->assertSame(__('core.engine.shell.refused_call'), $refused->output->get());
        $this->assertSame(ProcessStatus::Running, $this->processOf($runId, $runningId)->status);
    }

    public function test_a_command_its_driver_moved_to_the_background_goes_on_named_and_outlives_the_turn(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $requestId = $this->request($runId, ['tool_use_id' => 'call-1']);

        $this->finish($runId, [
            'tool_use_id' => 'call-1',
            'tool_response' => 'Command did not complete in time and was moved to the background (ID: b1).',
        ]);

        $stop = new HookCall('Stop', [], ToolType::Other, toolName: None::create(), shellCall: None::create());
        $recorded = $stop->withHookId((string) Str::ulid());

        $this->dispatch(new RecordHookCallCommand($runId, $recorded, HookResponse::neutral()));

        $process = $this->processOf($runId, $requestId);

        $this->assertSame(ProcessStatus::Running, $process->status);
        $this->assertSame(self::COMMAND, $process->name->get());
        $this->assertGreaterThan(0, $process->number->get());
        $this->assertLessThanOrEqual(Process::NAME_CHARACTERS_LIMIT, mb_strlen($process->name->get()));
    }

    public function test_a_stop_by_the_agents_own_tool_keeps_who_stopped_the_command(): void
    {
        $actor = $this->actor();
        $run = $this->workInRun($actor, 'work');
        $moved = $this->moveCommandToBackground($run->id);
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PostToolUse',
            'tool_use_id' => 'stop-call',
            'tool_name' => 'TaskStop',
            'tool_input' => ['task_id' => 'b1'],
        ]);

        $this->dispatch(new RecordHookCallCommand(
            $run->id,
            $call->withHookId((string) Str::ulid()),
            HookResponse::neutral(),
        ));

        $moved->refresh();

        $this->assertSame(StopReason::Driver, $moved->stop_reason->get());
        $this->assertSame($actor->actorId(), $moved->stopper_actor_id->get());
    }

    public function test_a_command_in_the_background_ends_when_its_driver_reports_its_end(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $requestId = $this->request($runId, ['tool_use_id' => 'call-1']);
        $this->finish($runId, ['tool_use_id' => 'call-1', 'tool_response' => ['backgroundTaskId' => 'b1']]);

        $notice = "<task-notification>\n<task-id>b1</task-id>\n<tool-use-id>call-1</tool-use-id>\n"
            ."<status>failed</status>\n<summary>Background command \"x\" failed (exit code 2)</summary>\n"
            .'</task-notification>';
        $prompt = new HookProtocol()->callOf([
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => $notice,
            'journal_background_outputs' => ['call-1' => 'two tests failed'],
        ]);

        $recorded = $prompt->withHookId((string) Str::ulid());

        $this->dispatch(new RecordHookCallCommand($runId, $recorded, HookResponse::neutral()));

        $process = $this->processOf($runId, $requestId);

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(2, $process->exit_code->get());
        $this->assertSame('two tests failed', $process->output->get());
    }

    public function test_a_quick_command_of_a_native_agent_gets_no_process(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $this->requestShellOfNative($runId);
        $this->finishShellOfNative($runId, 'done');

        $this->assertSame(0, Process::query()->count());
    }

    public function test_a_command_of_a_native_agent_gets_its_process_once_it_moves_to_the_background(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $requestId = $this->requestShellOfNative($runId);

        $this->travel(2)->minutes();
        $this->finishShellOfNative(
            $runId,
            'Command did not complete in time and was moved to the background (ID: b1).',
        );

        $process = $this->processOf($runId, $requestId);

        $this->assertSame(ProcessStatus::Running, $process->status);
        $this->assertSame('node shot.cjs', $process->name->get());
        $this->assertGreaterThan(0, $process->number->get());
        $this->assertTrue($process->isOfNative());
        $this->assertTrue($process->isMovedByDriver());
        $this->assertSame(2, $process->minutesRunning());
    }

    public function test_an_id_the_driver_repeats_in_a_run_gives_two_commands_and_its_finish_changes_neither(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $first = $this->request($runId, ['tool_use_id' => 'call-1']);
        $second = $this->request($runId, ['tool_use_id' => 'call-1']);

        $this->finish($runId, ['tool_use_id' => 'call-1']);

        $this->assertNotSame($first, $second);
        $this->assertSame(ProcessStatus::Running, $this->processOf($runId, $first)->status);
        $this->assertSame(ProcessStatus::Running, $this->processOf($runId, $second)->status);
    }

    public function test_two_blank_ids_give_two_commands_and_a_blank_finish_changes_neither(): void
    {
        $actor = $this->actor();
        $runId = $this->workInRun($actor, 'x')->id;

        $first = $this->request($runId, ['tool_use_id' => '']);
        $second = $this->request($runId, ['tool_use_id' => '  ']);

        $this->finish($runId, ['tool_use_id' => ' ']);

        $this->assertSame(2, Process::query()->forActor($actor->actorId())->count());
        $this->assertSame(ProcessStatus::Running, $this->processOf($runId, $first)->status);
        $this->assertSame(ProcessStatus::Running, $this->processOf($runId, $second)->status);
    }

    public function test_a_call_without_an_id_stays_unknown_and_the_next_identified_call_finishes(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $unnamed = $this->request($runId, []);

        $this->finish($runId, []);

        $named = $this->request($runId, ['tool_use_id' => 'call-2']);

        $this->finish($runId, ['tool_use_id' => 'call-2']);

        $this->assertSame(ProcessStatus::Running, $this->processOf($runId, $unnamed)->status);
        $this->assertSame(ProcessStatus::Finished, $this->processOf($runId, $named)->status);
    }

    public function test_an_id_reused_in_another_run_finishes_only_the_command_of_that_run(): void
    {
        $actor = $this->actor();
        $olderRunId = $this->workInRun($actor, 'a')->id;
        $older = $this->request($olderRunId, ['tool_use_id' => 'call-1']);
        $newerRunId = $this->workInRun($actor, 'b')->id;
        $newer = $this->request($newerRunId, ['tool_use_id' => 'call-1']);

        $this->finish($newerRunId, ['tool_use_id' => 'call-1']);

        $this->assertSame(ProcessStatus::Running, $this->processOf($olderRunId, $older)->status);
        $this->assertSame(ProcessStatus::Finished, $this->processOf($newerRunId, $newer)->status);
    }

    /**
     * Records the run's program asking to run the command, under an id of the journal's own as a hook request gets it,
     * and gives that id.
     *
     * @param  string  $runId
     * @param  array<string, mixed>  $payload
     * @return string
     */
    private function request(string $runId, array $payload): string
    {
        $hookId = (string) Str::ulid();
        $shell = ShellCall::requested('', self::COMMAND);
        $call = new HookCall('PreToolUse', $payload, ToolType::Shell, toolName: new Some('Bash'), shellCall: new Some($shell), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call->withHookId($hookId), HookResponse::neutral()));

        return $hookId;
    }

    /**
     * Records the run's shell tool finishing with what it printed.
     *
     * @param  string  $runId
     * @param  array<string, mixed>  $payload
     * @return void
     */
    private function finish(string $runId, array $payload): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'Bash',
            'tool_input' => ['command' => self::COMMAND],
            'tool_response' => ['stdout' => self::OUTPUT],
            ...$payload,
        ]);
        $hookId = (string) Str::ulid();

        $this->dispatch(new RecordHookCallCommand($runId, $call->withHookId($hookId), HookResponse::neutral()));
    }

    /**
     * The process of the run's request.
     */
    private function processOf(string $runId, string $requestId): Process
    {
        return Process::query()->withToolCall($runId, $requestId)->firstOrFail();
    }
}
