<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Agents\Drivers\Enums\DriverType;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\HostProcessReportType;
use App\Hosts\Protocol\HostRefusal;
use App\Models\Agents\AgentRuntime;
use App\Sessions\Commands\RunStopConditions\RunStopConditionsCommand;
use App\Values\StopCondition;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\Hosts\TestHostProcess;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A stop's attempt has its conditions run on its runtime's host under the session's gate, the agent's own terminal
 * waiting on them; an attempt of a session with no runtime stays pending, and a settled one is not run again.
 */
#[TestsCommand(RunStopConditionsCommand::class)]
final class RunStopConditionsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_opened_attempt_instructs_its_conditions_under_the_sessions_gate(): void
    {
        $this->journal->owner()->showDriverArrangements()->chooseActiveAccounts()->idleAgent('Writer', 'writing-helper')
            ->enrollHost('Mac', [base_path()]);
        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer
            ->openRuntime('Mac', base_path(), driverType: DriverType::Terminal));
        $opened = $this->journal->openedRuntimeOf('Writer');
        $this->journal->host('Mac', fn (TestEnrolledHost $mac) => $mac
            ->openProcessForStart('terminal', $opened->sessionId))
            ->hostProcess('terminal', fn (TestHostProcess $terminal) => $terminal
                ->report(HostProcessReportType::Running));

        $attempt = $this->journal->openStopAttempt($opened->sessionId);

        $instruction = $this->journal->hostInstructionsOn('Mac')[0];
        $payload = $this->journal->payloadOf($instruction);
        $condition = StopCondition::cleanWorktree();
        $workspace = AgentRuntime::query()->whereKey($opened->runtimeId)->sole()->canonical_folder;
        $this->journal->assertResult(
            [
                HostInstructionType::RunLimited,
                $opened->sessionId,
                [$this->journal->hostProcessCalled('terminal')->id],
                [
                    $condition->executable,
                    ...$condition->arguments,
                ],
                $workspace,
                $instruction->id,
            ],
            [
                $instruction->type,
                $payload['gate'],
                $payload['waiting'],
                $payload['runs'][0]['argv'],
                $payload['runs'][0]['folder'],
                $attempt->refresh()->run_instruction_id,
            ],
        );
    }

    public function test_a_settled_attempt_is_not_run_again(): void
    {
        $this->journal->owner()->showDriverArrangements()->chooseActiveAccounts()->idleAgent('Writer', 'writing-helper')
            ->enrollHost('Mac', [base_path()]);
        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer
            ->openRuntime('Mac', base_path(), driverType: DriverType::Terminal));
        $opened = $this->journal->openedRuntimeOf('Writer');
        $attempt = $this->journal->openStopAttempt($opened->sessionId);
        $this->journal->hostInstruction($this->journal->hostInstructionsOn('Mac')[0], fn (TestHostInstruction $instruction) => $instruction
            ->refuse(HostRefusal::NotAdmitted));

        $this->journal->asSystem(new RunStopConditionsCommand($attempt->id));

        $this->journal->assertResult(1, count($this->journal->hostInstructionsOn('Mac')));
    }
}
