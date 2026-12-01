<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Exceptions\GithubCliRefused;
use App\Connections\Integrations\Commands\StartGithubCliConnect\StartGithubCliConnectCommand;
use App\Connections\Integrations\Commands\StartGithubCliConnect\StartGithubCliConnectHandler;
use App\Hosts\Protocol\HostInstructionType;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Connecting through the GitHub CLI asks the machine's host for gh's token in a short run; with no machine host there
 * is nothing to ask.
 */
#[TestsCommand(StartGithubCliConnectCommand::class)]
final class StartGithubCliConnectTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_machine_host_is_given_the_run_that_prints_gh_s_token(): void
    {
        $this->journal->owner()->enrollHost('Mac', [base_path()]);

        $instructionId = $this->journal->asOwner(new StartGithubCliConnectCommand());

        $instruction = $this->journal->hostInstructionsOn('Mac')[0];
        $this->journal->assertResult(
            [$instructionId, HostInstructionType::RunLimited, StartGithubCliConnectHandler::GATE],
            [$instruction->id, $instruction->type, json_decode($instruction->payload, true)['gate'] ?? null],
        );
    }

    public function test_a_journal_with_no_machine_host_refuses(): void
    {
        $this->journal->owner();

        $this->expectExceptionObject(GithubCliRefused::noMachineHost());

        $this->journal->asOwner(new StartGithubCliConnectCommand());
    }
}
