<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\ForgetGithubCliAnswer\ForgetGithubCliAnswerCommand;
use App\Connections\Integrations\Commands\StartGithubCliConnect\StartGithubCliConnectCommand;
use App\Hosts\Enums\HostInstructionStatus;
use App\Models\Hosts\HostInstruction;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The run that printed gh's token lets go of what it printed and keeps only that it was done.
 */
#[TestsCommand(ForgetGithubCliAnswerCommand::class)]
final class ForgetGithubCliAnswerTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_answer_keeps_its_status_and_none_of_what_the_run_printed(): void
    {
        $this->journal->owner()->enrollHost('Mac', [base_path()]);
        $instructionId = $this->journal->asOwner(new StartGithubCliConnectCommand());
        $run = $this->journal->hostInstructionsOn('Mac')[0];
        $this->journal->hostInstruction($run, fn (TestHostInstruction $instruction) => $instruction
            ->answerWith(['results' => [[
                'status' => 'passed',
                'started_at' => '2026-12-01T05:18:58Z',
                'ended_at' => '2026-12-01T05:18:59Z',
                'exit_code' => 0,
                'signal' => null,
                'summary' => 'gho_RecordedFakeToken0000000000000000000',
                'output' => "gho_RecordedFakeToken0000000000000000000\n",
                'truncated' => false,
            ]]]));

        $this->journal->asOwner(new ForgetGithubCliAnswerCommand($instructionId));

        $instruction = HostInstruction::query()->whereKey($instructionId)->sole();
        $this->journal->assertResult(
            [HostInstructionStatus::Done, []],
            [$instruction->status, $instruction->answerFacts()],
        );
    }
}
