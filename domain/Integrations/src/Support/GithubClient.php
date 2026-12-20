<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Dto\ServiceRequest;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\IntegrationRegistry;
use SensitiveParameter;

/**
 * Reads from GitHub's API, through the checked client, which repositories a token reads and what a repository's newest
 * commit is. It keeps nothing.
 */
final readonly class GithubClient
{
    /**
     * The most repositories the picker lists.
     */
    private const int REPOSITORY_COUNT_LIMIT = 100;

    /**
     * The most characters of a branch's name.
     */
    private const int BRANCH_CHARACTER_LIMIT = 255;

    /**
     * The status GitHub answers a repository name the user has already with.
     */
    private const int NAME_TAKEN_STATUS = 422;

    /**
     * The most characters an owner/name of a repository holds.
     */
    private const int REPOSITORY_CHARACTER_LIMIT = 200;

    /**
     * A full commit hash, SHA-1 or SHA-256.
     */
    private const string COMMIT_HASH = '/^([0-9a-f]{40}|[0-9a-f]{64})$/D';

    public function __construct(
        private IntegrationClient $client,
        private IntegrationRegistry $services,
    ) {}

    /**
     * Refuses a repository the token cannot read.
     */
    public function assertReadable(#[SensitiveParameter] string $token, string $repository): void
    {
        $this->repositoryOf($token, $repository);
    }

    /**
     * The repository's default branch and the commit at its tip; refused when the token cannot read it or it has no
     * commit.
     */
    public function previewOf(#[SensitiveParameter] string $token, string $repository): RepositoryPreviewData
    {
        $found = $this->repositoryOf($token, $repository);

        $branch = $this->client->textOf(
            $this->github(),
            $found['default_branch'] ?? null,
            self::BRANCH_CHARACTER_LIMIT,
            $token,
        );

        return RepositoryPreviewData::from([
            'repository' => $repository,
            'branch' => $branch,
            'commit' => $this->tipOf($token, $repository, $branch),
        ]);
    }

    /**
     * Creates an empty repository of the name for the token's user and gives its owner/name; refused when the user has
     * one of that name already.
     */
    public function createRepository(#[SensitiveParameter] string $token, string $name, bool $isPrivate): string
    {
        $github = $this->github();

        $response = $this->client->post($github, ServiceRequest::record('user/repos'), $token, [
            'name' => $name,
            'private' => $isPrivate,
            'auto_init' => false,
        ]);

        if ($response->status() === self::NAME_TAKEN_STATUS) {
            throw RepositoryPublicationRefused::nameTaken($name);
        }

        if (! $response->successful()) {
            throw IntegrationAccountRefused::tokenRefused($github->name);
        }

        $made = $this->client->objectOf($github, $response);

        return $this->client->textOf($github, $made['full_name'] ?? null, self::REPOSITORY_CHARACTER_LIMIT, $token);
    }

    /**
     * The repositories the token reads, most recently updated first, whose names hold the words; refused when GitHub
     * does not answer with a list of them.
     *
     * @param  string  $token
     * @param  Option<string>  $words
     * @return list<GithubRepositoryData>
     */
    public function repositoriesOf(#[SensitiveParameter] string $token, Option $words = new None()): array
    {
        $github = $this->github();
        $listed = $this->listedRepositories($token);
        $repositories = [];

        foreach ($listed as $repository) {
            $this->assertListed($github, $repository);

            if (self::nameHolds($repository, $words)) {
                $repositories[] = GithubRepositoryData::from($repository);
            }
        }

        return $repositories;
    }

    /**
     * The repositories the token reads as GitHub answers them, most recently updated first.
     *
     * @param  string  $token
     * @return array<array-key, mixed>
     */
    private function listedRepositories(#[SensitiveParameter] string $token): array
    {
        $query = [
            'per_page' => self::REPOSITORY_COUNT_LIMIT,
            'sort' => 'updated',
        ];

        return $this->responseTo(
            ServiceRequest::list('user/repos', $query),
            $token,
            RepositoryImportRefused::listingFailed(),
        );
    }

    /**
     * The repository as GitHub answers it; refused when the token cannot read it.
     *
     * @param  string  $token
     * @param  string  $repository
     * @return array<array-key, mixed>
     */
    private function repositoryOf(#[SensitiveParameter] string $token, string $repository): array
    {
        $refusal = RepositoryImportRefused::unreadable($repository);

        return $this->responseTo(ServiceRequest::record("repos/{$repository}"), $token, $refusal);
    }

    /**
     * GitHub's JSON answer to the read; refused with the refusal given when GitHub does not answer with success.
     *
     * @param  ServiceRequest  $read
     * @param  string  $token
     * @param  RepositoryImportRefused  $refusal
     * @return array<array-key, mixed>
     */
    private function responseTo(
        ServiceRequest $read,
        #[SensitiveParameter] string $token,
        RepositoryImportRefused $refusal,
    ): array {
        $github = $this->github();
        $response = $this->client->get($github, $read, $token);

        if (! $response->successful()) {
            throw $refusal;
        }

        return $this->client->objectOf($github, $response);
    }

    /**
     * The full hash of the commit at the tip of the branch; refused when the repository has no commit.
     */
    private function tipOf(#[SensitiveParameter] string $token, string $repository, string $branch): string
    {
        $path = "repos/{$repository}/commits/".rawurlencode($branch);
        $refusal = RepositoryImportRefused::empty($repository);
        $commit = $this->responseTo(ServiceRequest::record($path), $token, $refusal)['sha'] ?? null;

        if (! is_string($commit) || preg_match(self::COMMIT_HASH, $commit) !== 1) {
            throw IntegrationAccountRefused::unusableResponse($this->github()->name);
        }

        return $commit;
    }

    /**
     * Refuses a listed repository without a full name, a private flag and the time it was updated.
     *
     * @phpstan-assert array{full_name: string, private: bool, updated_at: string} $repository
     *
     * @param  IntegrationManifestData  $github
     * @param  mixed  $repository
     * @return void
     */
    private function assertListed(IntegrationManifestData $github, mixed $repository): void
    {
        $isListed = is_array($repository)
            && is_string($repository['full_name'] ?? null)
            && is_bool($repository['private'] ?? null)
            && is_string($repository['updated_at'] ?? null);

        if (! $isListed) {
            throw IntegrationAccountRefused::unusableResponse($github->name);
        }
    }

    /**
     * Whether a repository's full name holds the words, in any case; every repository for no words.
     *
     * @param  array{full_name: string}  $repository
     * @param  Option<string>  $words
     * @return bool
     */
    private static function nameHolds(array $repository, Option $words = new None()): bool
    {
        $name = mb_strtolower($repository['full_name']);

        return $words->map(mb_strtolower(...))->map(str_contains($name, ?))->getOrElse(true);
    }

    /**
     * GitHub as its checked file offers it; refused when it is no longer offered.
     */
    private function github(): IntegrationManifestData
    {
        return $this->services->get(IntegrationManifestData::GITHUB);
    }
}
