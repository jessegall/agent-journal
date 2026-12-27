<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\HookProtocol;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Subagents\NativeSubagentReader;
use App\Engine\Sessions\Subagents\NativeSubagentReport;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NativeSubagentReader::class)]
final class NativeAgentReaderTest extends EngineTestCase
{
    public function test_a_recorded_child_is_reported_with_its_work_its_tool_and_what_it_wrote(): void
    {
        $runId = $this->startRun();

        $this->play($runId, 'subagent launch');
        $this->play($runId, 'subagent start');
        $this->play($runId, 'subagent tool call');

        $title = self::recorded('subagent launch')['tool_input']['description'];
        $running = $this->reportOf('agent-redacted');

        $this->assertSame($title, $running->title->get());
        $this->assertSame(self::recorded('subagent launch')['tool_input']['prompt'], $running->work->get());
        $this->assertSame(ToolType::Read, $running->currentTool->get());
        $this->assertTrue($running->result->isEmpty());

        $this->writeFile($runId, 'agent-redacted', '/projects/current/routes.php');

        $this->assertTrue($this->reportOf('agent-redacted')->currentTool->isEmpty());

        $this->play($runId, 'subagent stop');
        $this->play($runId, 'subagent launched');

        $this->assertSame('two', $this->reportOf('agent-redacted')->result->get());
        $this->assertSame($title, $this->reportOf('agent-redacted')->title->get());
    }

    public function test_children_that_start_in_another_order_get_their_own_work_once_their_tools_finish(): void
    {
        $runId = $this->startRun();

        $this->requestChild($runId, 'first');
        $this->requestChild($runId, 'second');

        $this->play($runId, 'subagent start', ['agent_id' => 'second']);
        $this->play($runId, 'subagent start', ['agent_id' => 'first']);

        $this->assertTrue($this->reportOf('second')->title->isEmpty());

        $this->play($runId, 'subagent launched', [
            'tool_use_id' => 'second',
            'tool_response' => ['agentId' => 'second'],
        ]);

        $this->assertSame('second', $this->reportOf('second')->title->get());

        $this->play($runId, 'subagent launched', [
            'tool_use_id' => 'first',
            'tool_response' => ['agentId' => 'first'],
        ]);

        $this->assertSame('first', $this->reportOf('first')->title->get());
    }

    public function test_a_child_whose_start_no_tool_requested_has_no_title(): void
    {
        $runId = $this->startRun();

        $this->play($runId, 'subagent start');

        $this->assertTrue($this->reportOf('agent-redacted')->title->isEmpty());
    }

    public function test_only_what_the_child_itself_did_is_its_work(): void
    {
        $runId = $this->startRun();

        $this->play($runId, 'subagent start');
        $this->play($runId, 'subagent tool call', ['tool_use_id' => 'read-1']);
        $this->play($runId, 'subagent tool call', ['tool_use_id' => 'read-2', 'agent_id' => 'other']);

        $this->writeFile($runId, 'agent-redacted', '/projects/current/routes.php');
        $this->writeFile($runId, 'other', '/projects/current/notes.php');

        $reader = $this->app->make(NativeSubagentReader::class);
        $toolCalls = $reader->toolCallsOf(self::keyOf('agent-redacted'));
        $changes = $reader->fileChangesOf(self::keyOf('agent-redacted'));

        $toolNames = array_map(static fn (DriverRunToolCall $call): string => $call->toolName(), $toolCalls);

        $this->assertSame(['Write', 'Read'], $toolNames);
        $this->assertSame(['routes.php'], array_column($changes, 'path'));
    }

    /**
     * What the run says about the child.
     */
    private function reportOf(string $childId): NativeSubagentReport
    {
        $key = self::keyOf($childId);

        return $this->app->make(NativeSubagentReader::class)->reportsOf([$key])[$key];
    }

    /**
     * The key of the child in the recorded session.
     */
    private static function keyOf(string $childId): string
    {
        return hash('sha256', TerminalDriver::key()."|session-redacted|{$childId}");
    }

    /**
     * Plays the request to start a child, with one name for the call and its work.
     */
    private function requestChild(string $runId, string $name): void
    {
        $this->play($runId, 'subagent launch', [
            'tool_use_id' => $name,
            'tool_input' => ['description' => $name],
        ]);
    }

    /**
     * Plays the request of the child to write the file, and its finish.
     */
    private function writeFile(string $runId, string $childId, string $path): void
    {
        $changes = [
            'agent_id' => $childId,
            'tool_name' => 'Write',
            'tool_use_id' => $path,
            'tool_input' => [
                'file_path' => $path,
                'content' => 'one',
            ],
        ];

        $response = ['type' => 'create', 'filePath' => $path, 'content' => 'one', 'structuredPatch' => []];

        $this->play($runId, 'subagent tool call', $changes);

        $this->play($runId, 'subagent tool call', [
            ...$changes,
            'hook_event_name' => 'PostToolUse',
            'tool_response' => $response,
        ]);
    }

    /**
     * The id of a terminal run of Claude Code in a project folder.
     */
    private function startRun(): string
    {
        $command = new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: new Some('/projects/current'),
        );

        return $this->dispatch($command)->id;
    }

    /**
     * Plays the hook call Claude Code was recorded making on the run, with the given fields changed.
     *
     * @param  string  $runId
     * @param  string  $name
     * @param  array<string, mixed>  $changes
     */
    private function play(string $runId, string $name, array $changes = []): void
    {
        $payload = array_replace_recursive(self::recorded($name), $changes);
        $call = new HookProtocol()->callOf($payload, None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    /**
     * The payload Claude Code was recorded sending.
     *
     * @param  string  $name
     * @return array<string, mixed>
     */
    private static function recorded(string $name): array
    {
        $recording = json_decode(
            (string) file_get_contents(base_path('tests/Recordings/Hooks/claude-hooks.json')),
            true,
        );

        return $recording['payloads'][$name];
    }
}
