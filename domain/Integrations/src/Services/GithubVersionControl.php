<?php

declare(strict_types=1);

namespace Domain\Integrations\Services;

use App\Engine\Options\Option;
use Domain\Integrations\Contracts\VersionControl;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Override;
use SensitiveParameter;

/**
 * GitHub, with the repositories of github.com.
 */
final readonly class GithubVersionControl implements VersionControl
{
    /**
     * The name GitHub takes beside a token.
     */
    private const string USERNAME = 'x-access-token';

    public function __construct(private RepositoryPreviewReader $repositories) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return IntegrationManifestData::GITHUB;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginWith(KeyPermit $permit, #[SensitiveParameter] string $key): GitLogin
    {
        return new GitLogin(self::USERNAME, $key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rightsOf(KeyPermit $permit, RepositoryAddress $address): Option
    {
        return $this->repositories->rightsOf($permit, $address->fullName());
    }
}
