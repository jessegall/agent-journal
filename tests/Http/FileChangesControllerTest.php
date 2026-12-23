<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Controllers\Hooks\FileChangesController;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(FileChangesController::class)]
final class FileChangesControllerTest extends EngineTestCase
{
    use RecordsNativeChildren;

    private const string TOKEN = 'scan-token';

    public function test_a_scan_report_is_recorded_under_the_run_its_token_names(): void
    {
        $run = $this->dispatch(new CreateDriverRunCommand($this->actor()->actorId(), 'chat', DriverRun::hashOf(self::TOKEN), StreamJsonDriver::class, workingFolder: None::create()));

        $report = [
            'folder' => '/projects/scratch',
            'changes' => [
                [
                    'path' => 'notes.md',
                    'type' => 'update',
                    'added' => 1,
                    'removed' => 1,
                    'entries' => [
                        [
                            'type' => 'del',
                            'text' => 'old',
                        ],
                        [
                            'type' => 'add',
                            'text' => 'new',
                        ],
                        [
                            'type' => 'context',
                            'text' => '',
                        ],
                    ],
                ],
            ],
        ];

        $this->withToken(self::TOKEN)->postJson('/file-changes', $report)->assertNoContent();

        $this->assertDatabaseHas('driver_run_file_changes', [
            'driver_run_id' => $run->id,
            'path' => 'notes.md',
            'removed' => 1,
        ]);
    }

    public function test_what_a_command_of_a_subagent_changed_stands_at_that_subagent(): void
    {
        $command = new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf(self::TOKEN),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        );
        $run = $this->dispatch($command);

        foreach (['call-own' => [], 'call-child' => ['agent_id' => 'a63b']] as $callId => $payload) {
            $call = new HookCall(
                'PreToolUse',
                ['session_id' => 'session', 'tool_use_id' => $callId, ...$payload],
                ToolType::Shell,
                toolName: new Some('Bash'),
                shellCall: new Some(ShellCall::requested($callId, 'true')),
            );

            $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

            $change = ['path' => "{$callId}.txt", 'type' => 'create', 'added' => 0, 'removed' => 0, 'entries' => []];

            $this->withToken(self::TOKEN)
                ->postJson('/file-changes', ['call' => $callId, 'changes' => [$change]])
                ->assertNoContent();
        }

        $this->assertDatabaseHas('driver_run_file_changes', ['path' => 'call-own.txt', 'native_subagent_key' => null]);
        $this->assertDatabaseMissing('driver_run_file_changes', ['path' => 'call-child.txt', 'native_subagent_key' => null]);
        $this->assertDatabaseHas('driver_run_file_changes', ['path' => 'call-child.txt']);
    }

    public function test_a_report_without_a_valid_token_is_refused(): void
    {
        $this->withToken('nobody')->postJson('/file-changes', ['changes' => []])->assertUnauthorized();

        $this->assertDatabaseCount('driver_run_file_changes', 0);
    }

    public function test_what_a_subagent_with_a_run_of_its_own_changed_stands_at_that_run(): void
    {
        $this->actor();
        $host = $this->host();
        $hostRunId = $this->runOf($host->actorId, 'claude');
        $childRun = $this->observedRunOf($this->startedChildOf($host, $hostRunId), $hostRunId);

        foreach (['call-own' => $hostRunId, 'call-child' => $childRun->id] as $callId => $runId) {
            $call = new HookCall(
                'PreToolUse',
                ['session_id' => 'session', 'tool_use_id' => $callId],
                ToolType::Shell,
                toolName: new Some('Bash'),
                shellCall: new Some(ShellCall::requested($callId, "run {$callId}")),
            );

            $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

            $change = ['path' => "{$callId}.txt", 'type' => 'create', 'added' => 0, 'removed' => 0, 'entries' => []];

            $this->withToken($this->tokenOf('claude'))
                ->postJson('/file-changes', ['call' => $callId, 'changes' => [$change]])
                ->assertNoContent();

            $this->assertDatabaseHas('driver_run_file_changes', [
                'path' => "{$callId}.txt",
                'driver_run_id' => $runId,
            ]);
        }
    }
}
