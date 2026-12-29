<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Services\GitServerVersionControl;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which services an owner turned off for the whole journal: no key goes out to one that is off.
 */
#[Scoped]
final readonly class ServiceSwitchReader
{
    /**
     * The key of the setting with whether the journal uses GitHub.
     */
    public const string GITHUB = 'integrations.uses_github';

    /**
     * The key of the setting with whether the journal uses the Git servers its users connected.
     */
    public const string GIT_SERVER = 'integrations.uses_git_servers';

    /**
     * The setting of each service that can be turned off, by the short name of the service.
     */
    private const array SETTINGS = [
        IntegrationManifestData::GITHUB => self::GITHUB,
        GitServerVersionControl::KEY => self::GIT_SERVER,
        GitlabVersionControl::KEY => self::GIT_SERVER,
    ];

    public function __construct(private Settings $settings) {}

    /**
     * Why no key goes out to the service; none while it is on, and for a service without a switch.
     *
     * @param  string  $provider  the short name of the service
     * @return Option<IntegrationAccountRefused>
     */
    public function refusalFor(string $provider): Option
    {
        $setting = self::SETTINGS[$provider] ?? null;

        if ($setting === null || $this->settings->switchOf($setting)) {
            return new None();
        }

        return new Some(IntegrationAccountRefused::serviceOff(self::nameOf($provider)));
    }

    /**
     * Why no key goes out for the repository; none while the service that keeps it is on.
     *
     * @param  RepositoryAddress  $address
     * @return Option<IntegrationAccountRefused>
     */
    public function refusalForRepository(RepositoryAddress $address): Option
    {
        if ($address->isAtGithub()) {
            return $this->refusalFor(IntegrationManifestData::GITHUB);
        }

        return $this->refusalFor(GitServerVersionControl::KEY);
    }

    /**
     * Refuses a service that is off.
     */
    public function assertOn(string $provider): void
    {
        foreach ($this->refusalFor($provider) as $refusal) {
            throw $refusal;
        }
    }

    /**
     * The service as a user reads it.
     */
    private static function nameOf(string $provider): string
    {
        return match ($provider) {
            GitServerVersionControl::KEY => __('integrations.git_server.name'),
            GitlabVersionControl::KEY => GitlabVersionControl::NAME,
            default => GithubSignInLine::SERVICE_NAME,
        };
    }
}
