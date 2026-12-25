<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Http\Controllers\ShowCloneCredentialsController;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Support\ServiceSwitchReader;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ShowCloneCredentialsController::class)]
final class ShowCloneCredentialsControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string CLONE_TOKEN = 'a-one-time-clone-token-for-the-test';

    private const string NO_STORE = 'no-store, private';

    public function test_the_attempt_s_token_gets_the_login_of_its_repository(): void
    {
        $this->cloningImport();

        $this->loginResponseFor(self::CLONE_TOKEN, self::READABLE_REPOSITORY)
            ->assertOk()
            ->assertSeeText('username=x-access-token')
            ->assertSeeText('password=fake-token-for-tests')
            ->assertHeader('Cache-Control', self::NO_STORE);
    }

    public function test_another_repository_another_token_or_an_ended_import_gets_nothing(): void
    {
        $this->withExceptionHandling();

        $import = $this->cloningImport();

        $this->loginResponseFor(self::CLONE_TOKEN, 'someone/else')->assertNotFound();
        $this->loginResponseFor('another-token', self::READABLE_REPOSITORY)->assertNotFound();

        $this->dispatch(
            new UpdateRepositoryImportCommand(
                $import->id,
                UpdateRepositoryImportData::fromRepositoryImportStatus(RepositoryImportStatus::Cloned),
            ),
        );

        $this->loginResponseFor(self::CLONE_TOKEN, self::READABLE_REPOSITORY)->assertNotFound();
    }

    public function test_a_clone_that_already_waits_gets_no_login_once_github_is_off(): void
    {
        $this->withExceptionHandling();
        $this->cloningImport();

        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GITHUB, false));

        $this->loginResponseFor(self::CLONE_TOKEN, self::READABLE_REPOSITORY)
            ->assertClientError()
            ->assertDontSeeText(self::FAKE_TOKEN);
    }

    /**
     * An import whose attempt started with the clone token.
     */
    private function cloningImport(): RepositoryImportResource
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));
        $data = StartCloneAttemptData::new(hash('sha256', self::CLONE_TOKEN));

        return $this->dispatch(new StartCloneAttemptCommand($import->id, $data));
    }

    /**
     * What the credential script gets when it requests for the repository's login.
     */
    private function loginResponseFor(string $token, string $repository): TestResponse
    {
        $request = "protocol=https\nhost=github.com\npath={$repository}.git\n";

        return $this->call('POST', route('integrations.imports.credentials'), [], [], [], [
            'HTTP_AUTHORIZATION' => "Bearer {$token}",
            'CONTENT_TYPE' => 'text/plain',
        ], $request);
    }
}
