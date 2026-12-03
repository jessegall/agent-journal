<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Actors\ActorReference;
use Domain\Integrations\Data\RepositoryPageData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The repositories the owner's connected GitHub account can read, a page at a time, narrowed to those whose name holds
 * the words searched for; the token is opened only for the request and never leaves this read.
 */
final readonly class GithubRepositories
{
    public function __construct(private GithubApi $github, private IntegrationCredentialStore $credentials) {}

    /**
     * @throws IntegrationNotConnected
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused
     */
    public function page(ActorReference $owner, int $page, string $words): RepositoryPageData
    {
        $account = IntegrationAccount::connectedGithubOf($owner);
        $token = $this->credentials->open($account->credential_ref, $owner, IntegrationProvider::Github);
        $listed = $this->github->repositoriesPage($token, $page);

        return RepositoryPageData::fromGithubPage($listed, $page, $words);
    }
}
