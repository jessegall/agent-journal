<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Services\GitServerVersionControl;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\ServiceSwitchReader;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServiceSwitchReader::class)]
final class ServiceSwitchReaderTest extends EngineTestCase
{
    use PlaysGitServer;
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_no_key_of_a_service_that_is_off_is_opened_and_that_of_another_still_is(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();
        $this->playGitServer();

        $user = $this->actor();
        $github = KeyPermit::of($this->githubAccount($user));
        $server = KeyPermit::of($this->accountOnServer($user));

        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GITHUB, false));

        $this->assertSame(self::SERVER_KEY, $this->opened($server, self::SERVER));
        $this->assertThrows(
            fn (): string => $this->opened($github, IntegrationManifestData::GIT_HOST),
            IntegrationAccountRefused::class,
            IntegrationAccountRefused::serviceOff('GitHub')->getMessage(),
        );

        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GITHUB, true));
        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GIT_SERVER, false));

        $this->assertNotSame('', $this->opened($github, IntegrationManifestData::GIT_HOST));
        $this->assertThrows(
            fn (): string => $this->opened($server, self::SERVER),
            IntegrationAccountRefused::class,
        );
    }

    public function test_no_account_of_a_service_that_is_off_is_connected(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();
        $this->playGitServer();

        $user = $this->actor();

        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GITHUB, false));
        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GIT_SERVER, false));

        $typed = new SignInAnswers([
            'repository' => 'https://'.self::SERVER.'/Team/sub/Site',
            'username' => self::SERVER_USER,
            'key' => self::SERVER_KEY,
        ]);

        $this->assertThrows(fn () => $this->githubAccount($user), IntegrationAccountRefused::class);
        $this->assertThrows(
            fn () => $this->app->make(GitServerVersionControl::class)->signIn($typed),
            SignInRefused::class,
        );

        Http::assertNothingSent();
    }

    /**
     * The key of the permit, as a new request opens it.
     */
    private function opened(KeyPermit $permit, string $host): string
    {
        $this->app->forgetScopedInstances();

        return $this->app->make(IntegrationSecretReader::class)->open($permit, $host);
    }

    /**
     * The GitHub account of the user.
     */
    private function githubAccount(Actor $user): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail($this->connectedAccount($user)->id);
    }
}
