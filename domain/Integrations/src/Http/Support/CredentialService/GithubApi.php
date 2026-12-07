<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support\CredentialService;

use Domain\Integrations\Data\GithubRepository;
use Domain\Integrations\Data\GithubRepositoryPage;
use Domain\Integrations\Dtos\GithubIdentity;
use Domain\Integrations\Enums\GitBodyEncoding;
use Domain\Integrations\Enums\GithubTokenUse;
use Domain\Integrations\Enums\GitRead;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Asks GitHub's API on behalf of a token: who it belongs to, so a token is only kept once GitHub confirmed it, and
 * which repositories it can read.
 */
final readonly class GithubApi
{
    private const string USER_ADDRESS = 'https://api.github.com/user';

    private const string REPOSITORIES_ADDRESS = 'https://api.github.com/user/repos';

    private const string REPOSITORY_ADDRESS = 'https://api.github.com/repos/';

    private const string GIT_ADDRESS = 'https://github.com/';

    /**
     * The most a clone's request to GitHub's Git may take, a pack streaming in included.
     */
    private const int GIT_SECOND_LIMIT = 600;

    private const string API_VERSION = '2022-11-28';

    private const int TIMEOUT_SECONDS = 10;

    public function __construct(private Factory $http) {}

    /**
     * @throws GithubTokenRefused
     */
    public function identityOf(#[SensitiveParameter] string $token): GithubIdentity
    {
        $response = $this->get($token, GithubTokenUse::Given, self::USER_ADDRESS);

        return new GithubIdentity((string) $response->json('id'), (string) $response->json('login'));
    }

    /**
     * One page of the repositories the token can read: its own, its collaborations and its organizations', newest
     * updated first.
     *
     * @throws GithubTokenRefused
     */
    public function repositoriesPage(#[SensitiveParameter] string $token, int $page, int $perPage): GithubRepositoryPage
    {
        $query = [
            'per_page' => $perPage,
            'page' => $page,
            'sort' => 'updated',
            'affiliation' => 'owner,collaborator,organization_member',
        ];

        $response = $this->get($token, GithubTokenUse::Kept, self::REPOSITORIES_ADDRESS, $query);
        $listed = $response->json();
        $mapped = array_map($this->repositoryOf(...), is_array($listed) ? $listed : []);
        $repositories = array_values($mapped);
        $hasNextPage = str_contains($response->header('Link'), 'rel="next"');

        return new GithubRepositoryPage($repositories, $hasNextPage);
    }

    /**
     * The repository of the owner/name as the token reads it now.
     *
     * @throws GithubTokenRefused when GitHub refuses the token or the repository is not there for it
     */
    public function repository(#[SensitiveParameter] string $token, string $fullName): GithubRepository
    {
        $address = self::REPOSITORY_ADDRESS.$fullName;
        $response = $this->get($token, GithubTokenUse::Kept, $address);
        $listed = $response->json();

        return $this->repositoryOf(is_array($listed) ? $listed : []);
    }

    /**
     * The advertisement of the repository's refs, streamed from GitHub's Git with the token.
     */
    public function gitAdvertisement(#[SensitiveParameter] string $token, string $fullName): Response
    {
        $address = self::GIT_ADDRESS.$fullName.'.git/'.GitRead::Advertisement->path();

        return $this->sendAdvertisementRead($token, $address);
    }

    /**
     * The pack the clone asks for with the body, streamed from GitHub's Git with the token.
     */
    public function gitPack(
        #[SensitiveParameter]
        string $token,
        string $fullName,
        string $body,
        GitBodyEncoding $encoding,
    ): Response {
        $address = self::GIT_ADDRESS.$fullName.'.git/'.GitRead::Pack->path();

        return $this->sendPackRead($token, $address, $body, $encoding);
    }

    private function sendAdvertisementRead(#[SensitiveParameter] string $token, string $address): Response
    {
        return $this->gitRequest($token, GitRead::Advertisement)->get($address, ['service' => 'git-upload-pack']);
    }

    private function sendPackRead(
        #[SensitiveParameter]
        string $token,
        string $address,
        string $body,
        GitBodyEncoding $encoding,
    ): Response {
        $contentType = GitRead::Pack->contentType();
        $request = $this->gitRequest($token, GitRead::Pack)->withHeaders($encoding->headers());

        return $request->withBody($body, $contentType)->post($address);
    }

    private function gitRequest(#[SensitiveParameter] string $token, GitRead $read): PendingRequest
    {
        return $this->http->withBasicAuth('x-access-token', $token)
            ->withHeaders(['Accept' => $read->accepts()])
            ->withOptions(['stream' => true, 'allow_redirects' => false])
            ->timeout(self::GIT_SECOND_LIMIT);
    }

    /**
     * @param  array<string, mixed>  $listed
     */
    private function repositoryOf(array $listed): GithubRepository
    {
        $description = $listed['description'] ?? null;
        $updatedAt = $listed['updated_at'] ?? null;
        $description = is_string($description) ? $description : null;
        $updatedAt = is_string($updatedAt) ? $updatedAt : null;

        return GithubRepository::from([
            'repository' => [
                'id' => (string) $listed['id'],
                'fullName' => (string) $listed['full_name'],
                'isPrivate' => (bool) $listed['private'],
                'description' => $description,
                'updatedAt' => $updatedAt,
            ],
            'defaultBranch' => (string) $listed['default_branch'],
        ]);
    }

    /**
     * @param  array<string, string|int>  $query
     *
     * @throws GithubTokenRefused
     */
    private function get(
        #[SensitiveParameter]
        string $token,
        GithubTokenUse $use,
        string $address,
        array $query = [],
    ): Response {
        try {
            $response = $this->http->withToken($token)
                ->accept('application/vnd.github+json')
                ->withHeaders(['X-GitHub-Api-Version' => self::API_VERSION])
                ->timeout(self::TIMEOUT_SECONDS)
                ->get($address, $query);
        } catch (ConnectionException $unreached) {
            throw $use->unchecked($unreached);
        }

        if ($this->hasExpiredCredentials($response)) {
            throw $use->refused();
        }

        if (! $response->successful()) {
            throw $use->unchecked();
        }

        return $response;
    }

    private function hasExpiredCredentials(\Illuminate\Http\Client\Response $response): bool
    {
        return $response->status() === 401;
    }
}
