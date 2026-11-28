<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Drivers\Commands\RecordOwnTerminal\RecordOwnTerminalCommand;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Enums\SessionProcessStatus;
use App\Hosts\Enums\HostProcessPurpose;
use App\Hosts\Enums\HostProcessStatus;
use App\Hosts\Protocol\HostProcessType;
use App\Models\Agents\AgentRuntime;
use App\Models\Hosts\HostProcess;
use Illuminate\Support\Str;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(RecordOwnTerminalCommand::class)]
final class RecordOwnTerminalTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_runtime_has_one_ordered_terminal_for_its_claimed_start(): void
    {
        $opened = $this->journal->owner()
            ->showDriverArrangements()
            ->chooseActiveAccounts()
            ->enrollHost('Mac', [base_path()])
            ->idleAgent('Driven')
            ->withAgent('Driven', fn (TestAgent $agent) => $agent
                ->openRuntime('Mac', base_path(), driverType: DriverType::ofOwnTerminal()))
            ->openedRuntimeOf('Driven');

        $record = new RecordOwnTerminalCommand($opened->runtimeId);
        $terminal = $this->journal->asSystem($record);
        $retry = $this->journal->asSystem($record);

        $process = HostProcess::query()->findOrFail($terminal->processId);
        $start = $this->journal->startOfSession($opened->sessionId);
        $this->journal->assertResult(
            [
                $retry->processId,
                HostProcessPurpose::AgentTerminal,
                HostProcessType::Terminal,
                HostProcessStatus::Ordered,
                $start->id,
                $start->host_id,
                SessionProcessStatus::Starting,
            ],
            [
                $process->id,
                $process->purpose,
                $process->type,
                $process->status,
                $process->session_process_id,
                $process->host_id,
                $start->status,
            ],
        );
    }

    public function test_the_terminal_starts_the_programs_own_conversation_by_a_uuid(): void
    {
        $opened = $this->journal->owner()
            ->showDriverArrangements()
            ->chooseActiveAccounts()
            ->enrollHost('Mac', [base_path()])
            ->idleAgent('Driven')
            ->withAgent('Driven', fn (TestAgent $agent) => $agent
                ->openRuntime('Mac', base_path(), driverType: DriverType::ofOwnTerminal()))
            ->openedRuntimeOf('Driven');

        $argv = $this->journal->asSystem(new RecordOwnTerminalCommand($opened->runtimeId))->plan->argv;
        $conversation = $argv[array_search('--session-id', $argv, true) + 1];

        $this->assertTrue(Str::isUuid($conversation));
        $this->assertSame($conversation, AgentRuntime::query()->findOrFail($opened->runtimeId)->conversation_id);
    }
}
