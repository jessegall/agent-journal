<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\RepositoryBranchData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Dto\ServiceRequest;
use Domain\Integrations\Enums\RepositoryRights;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\IntegrationRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Reads from GitHub's API, through the checked client, which repositories a token reads, and which branches a
 * repository has with their newest commits. It keeps nothing.
 */
#[Scoped]
final readonly class GithubClient
{
    /**
     * The header GitHub names the end of a token in; it is left out for a token without one.
     */
    private const string TOKEN_END_HEADER = 'GitHub-Authentication-Token-Expiration';

    /**
     * The most repositories GitHub gives in one answer.
     */
    private const int PAGE_REPOSITORY_LIMIT = 100;

    /**
     * The most characters of a branch's name.
     */
    private const int BRANCH_CHARACTER_LIMIT = 255;

    /**
     * The status GitHub answers a repository name the user has already with.
     */
    private const int NAME_TAKEN_STATUS = 422;

    /**
     * The status GitHub answers with when the token may not make a repository.
     */
    private const int NOT_ALLOWED_STATUS = 403;

    /**
     * The most characters an owner/name of a repository holds.
     */
    private const int REPOSITORY_CHARACTER_LIMIT = 200;

    /**
     * What the full name of a branch starts with in Git.
     */
    private const string BRANCH_PREFIX = 'refs/heads/';

    /**
     * A full commit hash, SHA-1 or SHA-256.
     */
    private const string COMMIT_HASH = '/^([0-9a-f]{40}|[0-9a-f]{64})$/D';

    /**
     * What a fine-grained token starts with, which its user limited at GitHub to repositories and rights.
     */
    private const string LIMITED_TOKEN_START = 'github_pat_';

    /**
     * The most public repositories of one list that are asked about.
     */
    private const int SELECTION_CHECK_LIMIT = 100;

    public function __construct(
        private IntegrationClient $client,
        private IntegrationRegistry $services,
    ) {}

    /**
     * The server the requests go to.
     */
    public function host(): string
    {
        return $this->github()->host;
    }

    /**
     * Whether its user limited the token to repositories they chose.
     */
    public function isLimited(#[SensitiveParameter] string $token): bool
    {
        return str_starts_with($token, self::LIMITED_TOKEN_START);
    }

    /**
     * Whether everybody can read the repository, as GitHub shows it without a token.
     */
    public function isPublic(string $repository): bool
    {
        return $this->client->responseWithoutToken(
            $this->github(),
            ServiceRequest::record("repos/{$repository}"),
        )->successful();
    }

    /**
     * Whether the repository is private and the token reads it.
     */
    public function canReadPrivate(#[SensitiveParameter] string $token, string $repository): bool
    {
        return $this->shownRepository($token, $repository)
            ->filter(static fn (array $found): bool => data_get($found, 'private') === true)
            ->isDefined();
    }

    /**
     * What the token may do with the repository; none when GitHub does not show it.
     *
     * @param  string  $token
     * @param  string  $repository
     * @return Option<RepositoryRights>
     */
    public function rightsOf(#[SensitiveParameter] string $token, string $repository): Option
    {
        return $this->shownRepository($token, $repository)->map(self::rightsIn(...));
    }

    /**
     * The day the token ends; none for one without an end.
     *
     * @param  string  $token
     * @return Option<CarbonImmutable>
     */
    public function endOf(#[SensitiveParameter] string $token): Option
    {
        $response = $this->client->get($this->github(), ServiceRequest::record('user'), $token);

        return Option::fromValue($response->header(self::TOKEN_END_HEADER))
            ->map(CarbonImmutable::parse(?));
    }

    /**
     * The repositories this one is a fork of, written owner/name: the one it was made of and the one all of them began
     * with. Empty for one that is no fork, or that GitHub does not show.
     *
     * @param  string  $token
     * @param  string  $repository
     * @return list<string>
     */
    public function originsOf(#[SensitiveParameter] string $token, string $repository): array
    {
        return $this->shownRepository($token, $repository)->map(self::originNamesOf(...))->getOrElse([]);
    }

    /**
     * The branch of the repository, its default one when none is given, and the commit at its tip; refused when the token
     * cannot read the repository, it has no commit or the branch is not there.
     *
     * @param  string  $token
     * @param  string  $repository
     * @param  Option<string>  $branch
     * @return RepositoryPreviewData
     */
    public function previewOf(
        #[SensitiveParameter] string $token,
        string $repository,
        Option $branch = new None(),
    ): RepositoryPreviewData {
        $found = $this->repositoryOf($token, $repository);

        foreach ($branch as $name) {
            $refusal = RepositoryImportRefused::branchGone($repository, $name);

            return $this->previewAt($token, $repository, $name, $refusal);
        }

        $default = $this->client->textOf(
            $this->github(),
            $found['default_branch'] ?? null,
            self::BRANCH_CHARACTER_LIMIT,
            $token,
        );

        $refusal = RepositoryImportRefused::branchGone($repository, $default);

        return $this->previewAt($token, $repository, $default, $refusal);
    }

    /**
     * Every branch of the repository with the commit at its tip, by name; refused when GitHub does not answer with a list
     * of them.
     *
     * @param  string  $token
     * @param  string  $repository
     * @return list<RepositoryBranchData>
     */
    public function branchesOf(#[SensitiveParameter] string $token, string $repository): array
    {
        // GitHub answers this read with every branch at once, where its list of branches gives a hundred at a time.
        $read = ServiceRequest::list("repos/{$repository}/git/matching-refs/heads/", []);
        $listed = $this->gitDataAt($read, $token, RepositoryImportRefused::listingFailed())->getOrElse([]);

        return array_values(array_map($this->branchOf(...), $listed));
    }

    /**
     * Creates an empty repository of the name for the token's user and gives its owner/name; refused when the user has
     * one of that name already, and when the token may not make one.
     */
    public function createRepository(#[SensitiveParameter] string $token, string $name, bool $isPrivate): string
    {
        $github = $this->github();

        $response = $this->client->post($github, ServiceRequest::record('user/repos'), $token, [
            'name' => $name,
            'private' => $isPrivate,
            'auto_init' => false,
        ]);

        if (! $response->successful()) {
            throw self::refusalOf($response, $name, $github);
        }

        $made = $this->client->objectOf($github, $response);

        return $this->client->textOf($github, $made['full_name'] ?? null, self::REPOSITORY_CHARACTER_LIMIT, $token);
    }

    /**
     * Why GitHub did not make the repository of the name.
     */
    private static function refusalOf(Response $response, string $name, IntegrationManifestData $github): DomainRefusal
    {
        return match ($response->status()) {
            self::NAME_TAKEN_STATUS => RepositoryPublicationRefused::nameTaken($name),
            self::NOT_ALLOWED_STATUS => RepositoryPublicationRefused::notAllowed(),
            default => IntegrationAccountRefused::tokenRefused($github->name),
        };
    }

    /**
     * The repositories the token reads, or was given when it is limited, most recently updated first; refused when
     * GitHub does not answer with a list of them, and when a limited token was given none.
     *
     * @param  string  $token
     * @return list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>
     */
    public function repositoriesOf(#[SensitiveParameter] string $token): array
    {
        $github = $this->github();
        $listed = $this->listedRepositories($token);
        $repositories = [];

        foreach ($listed as $repository) {
            $this->assertListed($github, $repository);

            $repositories[] = [
                'full_name' => $repository['full_name'],
                'private' => $repository['private'],
                'updated_at' => $repository['updated_at'],
                'can_push' => self::canPushTo($repository),
            ];
        }

        if ($this->isLimited($token)) {
            return $this->givenAmong($token, $repositories);
        }

        return $repositories;
    }

    /**
     * Those of the listed repositories a limited token was given: every private one, and a public one whose
     * collaborators it reads, as GitHub lets every such token read all that is public.
     *
     * @param  string  $token
     * @param  list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>  $listed
     * @return list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>
     */
    private function givenAmong(#[SensitiveParameter] string $token, array $listed): array
    {
        $given = [];
        $checkCount = 0;

        foreach ($listed as $repository) {
            if ($repository['private']) {
                $given[] = $repository;

                continue;
            }

            // Only who may push reads the collaborators, so there is nothing to ask for the others.
            if (! $repository['can_push'] || $checkCount === self::SELECTION_CHECK_LIMIT) {
                continue;
            }

            $checkCount++;

            if ($this->readsCollaborators($token, $repository['full_name'])) {
                $given[] = $repository;
            }
        }

        if ($given === []) {
            throw RepositoryImportRefused::noneGiven();
        }

        return $given;
    }

    /**
     * Whether the token reads who works on the repository, which changes nothing there.
     */
    private function readsCollaborators(#[SensitiveParameter] string $token, string $repository): bool
    {
        $read = ServiceRequest::list("repos/{$repository}/collaborators", ['per_page' => 1]);

        return $this->client->get($this->github(), $read, $token)->successful();
    }

    /**
     * The repositories the token reads as GitHub answers them, most recently updated first, page after page until the
     * last one or the most that are listed.
     *
     * @param  string  $token
     * @return list<mixed>
     */
    private function listedRepositories(#[SensitiveParameter] string $token): array
    {
        $listed = [];
        $page = 1;

        do {
            $answered = array_values($this->repositoryPage($token, $page));
            $listed = [...$listed, ...$answered];
            $page++;
        } while (count($answered) === self::PAGE_REPOSITORY_LIMIT
            && count($listed) < RepositoryListReader::COUNT_LIMIT);

        return $listed;
    }

    /**
     * One page of the repositories the token reads.
     *
     * @param  string  $token
     * @param  int  $page
     * @return array<array-key, mixed>
     */
    private function repositoryPage(#[SensitiveParameter] string $token, int $page): array
    {
        $query = [
            'per_page' => self::PAGE_REPOSITORY_LIMIT,
            'sort' => 'updated',
            'page' => $page,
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
     * GitHub's JSON answer to the read; refused when GitHub no longer accepts the token, and with the refusal given
     * when it does not answer with success.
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
        $response = $this->client->get($this->github(), $read, $token);

        return $this->objectIn($response, $refusal);
    }

    /**
     * What GitHub answers to a read of the Git data of a repository; none for one without a commit, which it calls a
     * conflict.
     *
     * @param  ServiceRequest  $read
     * @param  string  $token
     * @param  RepositoryImportRefused  $refusal
     * @return Option<array<array-key, mixed>>
     */
    private function gitDataAt(
        ServiceRequest $read,
        #[SensitiveParameter] string $token,
        RepositoryImportRefused $refusal,
    ): Option {
        $response = $this->client->get($this->github(), $read, $token);

        return Option::when(! $response->conflict(), fn (): array => $this->objectIn($response, $refusal));
    }

    /**
     * The repository as GitHub shows it to the token; none when it does not.
     *
     * @param  string  $token
     * @param  string  $repository
     * @return Option<array<array-key, mixed>>
     */
    private function shownRepository(#[SensitiveParameter] string $token, string $repository): Option
    {
        $github = $this->github();
        $response = $this->client->get($github, ServiceRequest::record("repos/{$repository}"), $token);

        return Option::when($response->successful(), fn (): array => $this->client->objectOf($github, $response));
    }

    /**
     * What a repository GitHub shows may be used for.
     *
     * @param  array<array-key, mixed>  $found
     * @return RepositoryRights
     */
    private static function rightsIn(array $found): RepositoryRights
    {
        if (self::canPushTo($found)) {
            return RepositoryRights::Write;
        }

        return RepositoryRights::Read;
    }

    /**
     * The owner/name of what a repository was forked from, as GitHub shows it.
     *
     * @param  array<array-key, mixed>  $found
     * @return list<string>
     */
    private static function originNamesOf(array $found): array
    {
        $names = [$found['parent']['full_name'] ?? null, $found['source']['full_name'] ?? null];

        return array_values(array_filter($names, is_string(...)));
    }

    /**
     * Whether the token may push to the repository as GitHub answered it; one that does not say so takes a push.
     *
     * @param  array<array-key, mixed>  $repository
     * @return bool
     */
    private static function canPushTo(array $repository): bool
    {
        return data_get($repository, 'permissions.push', true) === true;
    }

    /**
     * The object GitHub answered with; refused when the token is no longer good, and with the refusal given otherwise.
     *
     * @param  Response  $response
     * @param  RepositoryImportRefused  $refusal
     * @return array<array-key, mixed>
     */
    private function objectIn(Response $response, RepositoryImportRefused $refusal): array
    {
        if ($response->unauthorized()) {
            throw RepositoryImportRefused::tokenExpired();
        }

        if (! $response->successful()) {
            throw $refusal;
        }

        return $this->client->objectOf($this->github(), $response);
    }

    /**
     * The branch of the repository and the commit at its tip, none for an empty repository; refused with the refusal given
     * when it is not there.
     */
    private function previewAt(
        #[SensitiveParameter] string $token,
        string $repository,
        string $branch,
        RepositoryImportRefused $refusal,
    ): RepositoryPreviewData {
        $path = "repos/{$repository}/git/ref/heads/".rawurlencode($branch);
        $reference = $this->gitDataAt(ServiceRequest::record($path), $token, $refusal);

        return RepositoryPreviewData::from([
            'repository' => $repository,
            'branch' => $branch,
            'commit' => $reference->map($this->commitOf(...)),
        ]);
    }

    /**
     * The branch a listed Git reference stands for; refused for anything else.
     */
    private function branchOf(mixed $reference): RepositoryBranchData
    {
        $name = data_get($reference, 'ref');

        if (! is_string($name) || ! str_starts_with($name, self::BRANCH_PREFIX)) {
            throw IntegrationAccountRefused::unusableResponse($this->github()->name);
        }

        return RepositoryBranchData::from([
            'name' => substr($name, strlen(self::BRANCH_PREFIX)),
            'commit' => $this->commitOf($reference),
        ]);
    }

    /**
     * The full hash of the commit a Git reference points to; refused for anything else.
     */
    private function commitOf(mixed $reference): string
    {
        $commit = data_get($reference, 'object.sha');

        if (! is_string($commit) || preg_match(self::COMMIT_HASH, $commit) !== 1) {
            throw IntegrationAccountRefused::unusableResponse($this->github()->name);
        }

        return $commit;
    }

    /**
     * Refuses a listed repository without a full name, a private flag and the time it was updated.
     *
     * @phpstan-assert array{full_name: string, private: bool, updated_at: string, permissions?: array{push?: bool}} $repository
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
     * GitHub, as its file describes it.
     */
    private function github(): IntegrationManifestData
    {
        return $this->services->github();
    }
}
