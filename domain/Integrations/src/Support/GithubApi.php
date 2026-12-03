<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Dtos\GithubIdentity;
use Domain\Integrations\Dtos\GithubRepository;
use Domain\Integrations\Dtos\GithubRepositoryPage;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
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

    private const int REPOSITORIES_PER_PAGE = 30;

    private const string API_VERSION = '2022-11-28';

    private const int TIMEOUT_SECONDS = 10;

    public function __construct(private Factory $http) {}

    /**
     * @throws GithubTokenRefused
     */
    public function identityOf(#[SensitiveParameter] string $token): GithubIdentity
    {
        $response = $this->get($token, self::USER_ADDRESS);

        return new GithubIdentity((string) $response->json('id'), (string) $response->json('login'));
    }

    /**
     * One page of the repositories the token can read: its own, its collaborations and its organizations', newest
     * updated first.
     *
     * @throws GithubTokenRefused
     */
    public function repositoriesPage(#[SensitiveParameter] string $token, int $page): GithubRepositoryPage
    {
        $query = [
            'per_page' => self::REPOSITORIES_PER_PAGE,
            'page' => $page,
            'sort' => 'updated',
            'affiliation' => 'owner,collaborator,organization_member',
        ];
        $response = $this->get($token, self::REPOSITORIES_ADDRESS, $query);
        $listed = $response->json();
        $repositories = array_values(array_map($this->repositoryOf(...), is_array($listed) ? $listed : []));
        $hasNextPage = str_contains($response->header('Link'), 'rel="next"');

        return new GithubRepositoryPage($repositories, $hasNextPage);
    }

    /**
     * @param  array<string, mixed>  $listed
     */
    private function repositoryOf(array $listed): GithubRepository
    {
        return new GithubRepository(
            (string) $listed['id'],
            (string) $listed['full_name'],
            (bool) $listed['private'],
            (string) $listed['default_branch'],
        );
    }

    /**
     * @param  array<string, string|int>  $query
     *
     * @throws GithubTokenRefused
     */
    private function get(#[SensitiveParameter] string $token, string $address, array $query = []): Response
    {
        try {
            $response = $this->http->withToken($token)
                ->accept('application/vnd.github+json')
                ->withHeaders(['X-GitHub-Api-Version' => self::API_VERSION])
                ->timeout(self::TIMEOUT_SECONDS)
                ->get($address, $query);
        } catch (ConnectionException $unreached) {
            throw GithubTokenRefused::unanswered($unreached);
        }

        if ($response->status() === 401) {
            throw GithubTokenRefused::badCredentials();
        }

        if (! $response->successful()) {
            throw GithubTokenRefused::unanswered();
        }

        return $response;
    }
}
