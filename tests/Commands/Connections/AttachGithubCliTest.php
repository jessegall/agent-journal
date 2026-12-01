<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Exceptions\GithubCliRefused;
use App\Connections\Integrations\Commands\AttachGithubCli\AttachGithubCliCommand;
use App\Connections\Integrations\Commands\StartGithubCliConnect\StartGithubCliConnectCommand;
use App\Connections\Integrations\Enums\ApplicationStatus;
use App\Connections\Integrations\Enums\CredentialSource;
use App\Connections\Integrations\IntegrationSecrets;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The token the machine's gh printed connects the GitHub account it belongs to, under an application of the GitHub
 * CLI; a run that printed no token refuses with what gh lacked.
 */
#[TestsCommand(AttachGithubCliCommand::class)]
final class AttachGithubCliTest extends TestCase
{
    use ArrangesOwnersConnects;
    use RefreshHookDatabase;

    private const string TOKEN = 'gho_RecordedFakeToken0000000000000000000';

    private const int NOT_INSTALLED = 127;

    private string $instructionId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arrangeConnects();
        $this->journal->enrollHost('Mac', [base_path()])->playIdentityOf('github');
        $this->instructionId = $this->journal->asOwner(new StartGithubCliConnectCommand());
    }

    protected function tearDown(): void
    {
        $this->forgetConnects();

        parent::tearDown();
    }

    public function test_gh_s_token_connects_its_github_account_sealed_under_a_cli_application(): void
    {
        $this->answerRun(0, self::TOKEN."\n");

        $accountId = $this->journal->asOwner(new AttachGithubCliCommand($this->instructionId));

        $account = IntegrationAccount::query()->whereKey($accountId)->sole();
        $application = IntegrationApplication::query()->findOrFail($account->application_id);
        $grant = $this->app->make(IntegrationSecrets::class)
            ->read((string) $account->secret_ref, $application->id, $account->generation);
        $this->journal->assertResult(
            ['octo-tester', CredentialSource::GithubCli, ApplicationStatus::Registered, self::TOKEN],
            [$account->label, $application->credential_source, $application->status, $grant->accessToken],
        );
    }

    public function test_a_run_with_no_gh_refuses_as_not_installed(): void
    {
        $this->answerRun(self::NOT_INSTALLED, '');

        $this->expectExceptionObject(GithubCliRefused::notInstalled());

        $this->journal->asOwner(new AttachGithubCliCommand($this->instructionId));
    }

    public function test_a_run_that_printed_no_token_refuses_as_not_signed_in(): void
    {
        $this->answerRun(1, '');

        $this->expectExceptionObject(GithubCliRefused::notSignedIn());

        $this->journal->asOwner(new AttachGithubCliCommand($this->instructionId));
    }

    public function test_a_run_the_host_has_not_answered_refuses(): void
    {
        $this->expectExceptionObject(GithubCliRefused::notAnswered());

        $this->journal->asOwner(new AttachGithubCliCommand($this->instructionId));
    }

    private function answerRun(int $exitCode, string $output): void
    {
        $instruction = $this->journal->hostInstructionsOn('Mac')[0];
        $this->journal->hostInstruction($instruction, fn (TestHostInstruction $instruction) => $instruction
            ->answerWith(['results' => [[
                'status' => $exitCode === 0 ? 'passed' : 'failed',
                'started_at' => '2026-12-01T05:18:58Z',
                'ended_at' => '2026-12-01T05:18:59Z',
                'exit_code' => $exitCode,
                'signal' => null,
                'summary' => trim($output),
                'output' => $output,
                'truncated' => false,
            ]]]));
    }
}
