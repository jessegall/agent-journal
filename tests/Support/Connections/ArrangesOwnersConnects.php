<?php

declare(strict_types=1);

namespace Tests\Support\Connections;

use App\Accounts\Enums\CommandEntry;
use App\Connections\Integrations\Commands\PassIntegrationChallenge\PassIntegrationChallengeCommand;
use App\Connections\Integrations\Commands\PassIntegrationHandoff\PassIntegrationHandoffCommand;
use App\Connections\Integrations\Commands\SaveIntegrationApplication\SaveIntegrationApplicationCommand;
use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Connections\Integrations\ConnectPolicies;
use App\Connections\Integrations\Enums\CredentialSource;
use App\Connections\Integrations\GrantBundle;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationSecrets;
use App\Connections\Integrations\Values\ChallengeStep;
use App\Connections\Integrations\Values\InstanceBase;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Settings\CoreSettings;
use App\Settings\SettingRegistry;
use App\Support\ActorReference;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The journal owner's Connect at hosted GitLab, for command tests that run as the owner: a public callback origin, a
 * folder for sealed credentials, the owner's application and, when asked, a connected account.
 */
trait ArrangesOwnersConnects
{
    protected const string ORIGIN = 'https://callbacks.example';

    protected const string RETURN_ADDRESS = 'https://callbacks.example/integrations/callback/gitlab/authorization';

    protected const string CALLBACK_ENTRY = 'integration callback';

    protected string $sealedFolder;

    protected function arrangeConnects(): void
    {
        $this->sealedFolder = sys_get_temp_dir().'/owner-connects-'.bin2hex(random_bytes(6));
        mkdir($this->sealedFolder, 0o700, true);
        config([
            'journal.files.places.integration-secrets' => $this->sealedFolder,
            'journal.integrations.secrets_key' => base64_encode(str_repeat('k', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)),
        ]);
        $this->journal->owner()->setting(
            SettingRegistry::CORE,
            $this->app->make(CoreSettings::class)->tunnelAddress,
            self::ORIGIN,
        );
    }

    protected function forgetConnects(): void
    {
        new Filesystem()->deleteDirectory($this->sealedFolder);
    }

    protected function owner(): ActorReference
    {
        return ActorReference::forUser($this->journal->ownerUser()->id);
    }

    protected function ownersApplication(): IntegrationApplication
    {
        $policy = $this->app->make(ConnectPolicies::class)
            ->policyFor('gitlab', InstanceBase::fromHttps('https://gitlab.com'), 'client-1', self::RETURN_ADDRESS);
        $approved = $this->app->make(IntegrationApprovals::class)->approve($policy);
        $application = IntegrationApplication::create($this->owner(), $policy, self::ORIGIN, $approved);
        $application->recordRegistration('client-1', 'client-1', '', 'client-secret-1', $approved);

        return $application;
    }

    protected function ownersAccount(): IntegrationAccount
    {
        $authorization = ExternalAuthorization::create($this->owner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);

        return IntegrationAccount::create($this->owner(), $this->ownersApplication(), $authorization, 'ada', ['read_api'], 'grant-1');
    }

    /**
     * The owner's GitHub account connected through the GitHub CLI on the machine, its token sealed as gh gave it.
     */
    protected function ownersCliAccount(): IntegrationAccount
    {
        $policy = $this->app->make(ConnectPolicies::class)
            ->policyFor('github', InstanceBase::fromHttps('https://github.com'), '', '');
        $approved = $this->app->make(IntegrationApprovals::class)->approve($policy);
        $source = CredentialSource::GithubCli;
        $application = IntegrationApplication::create($this->owner(), $policy, '', $approved, $source);
        $tenant = ExternalAuthorization::NO_TENANT;
        $authorization = ExternalAuthorization::create($this->owner(), $application->issuer, 'github-cli', '4200001', $tenant);
        $account = IntegrationAccount::create($this->owner(), $application, $authorization, 'octo-tester', [], 'grant-cli');
        $this->app->make(IntegrationSecrets::class)
            ->stage('grant-cli', $application->id, $account->generation, GrantBundle::ofToken('gho_RecordedFakeToken'));

        return $account;
    }

    /**
     * The owner starts a Connect at hosted GitLab; the answer is the code of its first browser step.
     */
    protected function startConnect(string $requestId): string
    {
        return $this->codeOf($this->journal->asOwner(new StartIntegrationCommand('gitlab', 'https://gitlab.com', $requestId)));
    }

    protected function passHandoff(string $code): ChallengeStep
    {
        return $this->journal->runAsJournal(CommandEntry::IntegrationCallback, self::CALLBACK_ENTRY, new PassIntegrationHandoffCommand($code));
    }

    /**
     * A started Connect taken through its handoff and its owner's challenge, its client registered: the continue code
     * and the browser's cookie.
     *
     * @return array{string, Cookie}
     */
    protected function connectToContinue(string $requestId): array
    {
        $step = $this->passHandoff($this->startConnect($requestId));
        $continue = $this->journal->asOwner(new PassIntegrationChallengeCommand($this->codeOf($step->challengeAddress)));
        $application = IntegrationApplication::query()->sole();

        if (! $application->isRegistered()) {
            $this->app->make(IntegrationSecrets::class)->stageValue('client-secret-one', $application->id, 'client-secret');
            $this->journal->asOwner(new SaveIntegrationApplicationCommand($application->id, 'client-1', 'client-secret-one'));
        }

        return [$this->codeOf($continue), $step->cookie()];
    }

    protected function codeOf(string $address): string
    {
        return basename((string) parse_url($address, PHP_URL_PATH));
    }
}
