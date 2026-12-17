<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\PrivateHttpClient;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Dto\GithubIdentity;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Illuminate\Http\Client\PendingRequest;
use SensitiveParameter;

/**
 * Queries GitHub's API for what a token can do: who it belongs to and which repositories it reads. It keeps nothing.
 */
final readonly class GithubClient
{
    /**
     * The api.
     */
    private const string API = 'https://api.github.com';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 20;

    /**
     * The most repositories the picker lists.
     */
    private const int REPOSITORY_COUNT_LIMIT = 100;

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * Who GitHub says the token belongs to; refused when GitHub does not accept the token.
     */
    public function identityOf(#[SensitiveParameter] string $token): GithubIdentity
    {
        $response = $this->request($token)->get('user');

        if (! $response->successful()) {
            throw IntegrationAccountRefused::tokenRefused('GitHub');
        }

        return GithubIdentity::from([
            'remoteId' => (string) $response->json('id'),
            'login' => (string) $response->json('login'),
        ]);
    }

    /**
     * Refuses a repository the token cannot read.
     */
    public function assertReadable(#[SensitiveParameter] string $token, string $repository): void
    {
        $response = $this->request($token)->get("repos/{$repository}");

        if (! $response->successful()) {
            throw RepositoryImportRefused::unreadable($repository);
        }
    }

    /**
     * The repository's default branch and the commit at its tip; refused when the token cannot read it or it has no
     * commit.
     */
    public function previewOf(#[SensitiveParameter] string $token, string $repository): RepositoryPreviewData
    {
        $branch = $this->defaultBranchOf($token, $repository);

        return RepositoryPreviewData::from([
            'repository' => $repository,
            'branch' => $branch,
            'commit' => $this->tipOf($token, $repository, $branch),
        ]);
    }

    /**
     * The repository's default branch; refused when the token cannot read the repository.
     */
    private function defaultBranchOf(#[SensitiveParameter] string $token, string $repository): string
    {
        $response = $this->request($token)->get("repos/{$repository}");

        if (! $response->successful()) {
            throw RepositoryImportRefused::unreadable($repository);
        }

        return (string) $response->json('default_branch');
    }

    /**
     * The commit at the tip of the branch; refused when the repository has no commit.
     */
    private function tipOf(#[SensitiveParameter] string $token, string $repository, string $branch): string
    {
        $response = $this->request($token)->get("repos/{$repository}/commits/{$branch}");

        if (! $response->successful()) {
            throw RepositoryImportRefused::empty($repository);
        }

        return (string) $response->json('sha');
    }

    /**
     * The repositories the token reads, most recently updated first, whose names hold the words; refused when GitHub
     * does not answer.
     *
     * @param  string  $token
     * @param  string  $words
     * @return list<GithubRepositoryData>
     */
    public function repositoriesOf(#[SensitiveParameter] string $token, string $words): array
    {
        $query = [
            'per_page' => self::REPOSITORY_COUNT_LIMIT,
            'sort' => 'updated',
        ];

        $response = $this->request($token)->get('user/repos', $query);

        if (! $response->successful()) {
            throw RepositoryImportRefused::listingFailed();
        }

        /**
         * @var list<array{full_name: string, private: bool, updated_at: string}> $listed
         */
        $listed = $response->json();
        $matching = array_filter($listed, static fn (array $repository): bool => self::nameHolds($repository, $words));

        $repositories = GithubRepositoryData::collect(array_values($matching));

        return array_values($repositories);
    }

    /**
     * Whether a repository's full name holds the words, in any case; every repository for no words.
     *
     * @param  array{full_name: string}  $repository
     * @param  string  $words
     * @return bool
     */
    private static function nameHolds(array $repository, string $words): bool
    {
        return str_contains(mb_strtolower($repository['full_name']), mb_strtolower(trim($words)));
    }

    /**
     * A request to GitHub's API with the token.
     */
    private function request(#[SensitiveParameter] string $token): PendingRequest
    {
        return $this->http->request()->baseUrl(self::API)
            ->withToken($token)
            ->accept('application/vnd.github+json')
            ->timeout(self::SECONDS_LIMIT);
    }
}
