<?php

declare(strict_types=1);

namespace Domain\Integrations\Services;

use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Integrations\Contracts\KeyDetailsReader;
use Domain\Integrations\Contracts\RepositoryCreator;
use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\KeyDetails;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\KeyScope;
use Domain\Integrations\Support\GithubClient;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Override;
use SensitiveParameter;

/**
 * GitHub, with the repositories of github.com.
 */
final readonly class GithubVersionControl implements KeyDetailsReader, RepositoryCreator, RepositoryListReader
{
    /**
     * The name GitHub takes beside a token.
     */
    private const string USERNAME = 'x-access-token';

    /**
     * What a fine-grained token starts with, which its user limited at GitHub to repositories and rights.
     */
    private const string LIMITED_KEY = 'github_pat_';

    public function __construct(
        private RepositoryPreviewReader $repositories,
        private GithubClient $github,
        private IntegrationSecretReader $credentials,
    ) {}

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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function icon(): Icon
    {
        return Icon::Github;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function detailsOf(string $server, #[SensitiveParameter] string $key): KeyDetails
    {
        $scope = Option::when(str_starts_with($key, self::LIMITED_KEY), KeyScope::Limited);

        return new KeyDetails($this->github->endOf($key), $scope);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function repositoriesOf(KeyPermit $permit): array
    {
        $key = $this->credentials->open($permit, $this->github->host());

        return $this->github->repositoriesOf($key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createRepository(KeyPermit $permit, string $name, bool $isPrivate): string
    {
        $key = $this->credentials->open($permit, $this->github->host());

        return $this->github->createRepository($key, $name, $isPrivate);
    }
}
