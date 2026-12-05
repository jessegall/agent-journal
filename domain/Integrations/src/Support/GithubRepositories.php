<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Actors\ActorReference;
use App\Projects\Data\RepositoryPageData;
use Domain\Integrations\Dtos\GithubRepository;
use Domain\Integrations\Enums\GitBodyEncoding;
use Domain\Integrations\Enums\GithubTokenUse;
use Domain\Integrations\Enums\GitRead;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * The repositories the owner's connected GitHub account can read, a page at a time, narrowed to those whose name holds
 * the words searched for; the token is opened only for the request and never leaves this read.
 */
final readonly class GithubRepositories
{
    /**
     * The repositories one page of the list shows.
     */
    public const int PAGE_SIZE = 30;

    /**
     * How many repositories GitHub gives at most on one of its pages.
     */
    private const int GITHUB_PAGE_LIMIT = 100;

    /**
     * How many of GitHub's pages a search reads at most: the first thousand repositories.
     */
    private const int SEARCHED_PAGE_LIMIT = 10;

    public function __construct(private GithubApi $github, private IntegrationCredentialStore $credentials) {}

    /**
     * A page of the repositories the owner's account reads; with words, those of its repositories whose names hold
     * them, searched across GitHub's pages rather than within one.
     *
     * @throws IntegrationNotConnected
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused
     */
    public function page(ActorReference $owner, int $page, string $words): RepositoryPageData
    {
        $token = $this->tokenOf($owner);

        if (trim($words) === '') {
            $listed = $this->github->repositoriesPage($token, $page, self::PAGE_SIZE);

            return $this->pageOf($listed->repositories, $page, $words, $listed->hasNextPage);
        }

        return $this->searchedPage($token, $words);
    }

    /**
     * The repository the owner picked, read again from GitHub just before it is cloned, so a renamed or replaced one is
     * never cloned in its place.
     *
     * @throws IntegrationNotConnected
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused when GitHub no longer gives the account that repository under that id
     */
    public function picked(ActorReference $owner, string $repositoryId, string $fullName): GithubRepository
    {
        $repository = $this->github->repository($this->tokenOf($owner), $fullName);

        if ($repository->id !== $repositoryId) {
            throw GithubTokenUse::Kept->refused();
        }

        return $repository;
    }

    /**
     * One Git read of the repository for the owner's clone, with the owner's token opened only for it.
     *
     * @throws IntegrationNotConnected
     * @throws CredentialUnreadable
     */
    public function gitRead(
        ActorReference $owner,
        string $fullName,
        GitRead $read,
        string $body,
        GitBodyEncoding $encoding,
    ): Response {
        $token = $this->tokenOf($owner);

        return match ($read) {
            GitRead::Advertisement => $this->github->gitAdvertisement($token, $fullName),
            GitRead::Pack => $this->github->gitPack($token, $fullName, $body, $encoding),
        };
    }

    /**
     * The first page of the repositories whose names hold the words, read from GitHub's pages until enough match or
     * the pages end.
     */
    private function searchedPage(#[SensitiveParameter] string $token, string $words): RepositoryPageData
    {
        $matching = [];

        for ($githubPage = 1; $githubPage <= self::SEARCHED_PAGE_LIMIT; $githubPage++) {
            $listed = $this->github->repositoriesPage($token, $githubPage, self::GITHUB_PAGE_LIMIT);
            $named = array_filter($listed->repositories, fn (GithubRepository $one) => $one->isNamedBy($words));

            $matching = [
                ...$matching,
                ...array_values($named),
            ];

            if (! $listed->hasNextPage || count($matching) >= self::PAGE_SIZE) {
                break;
            }
        }

        $shown = array_slice($matching, 0, self::PAGE_SIZE);

        return $this->pageOf($shown, 1, $words, false);
    }

    /**
     * @param  list<GithubRepository>  $repositories
     */
    private function pageOf(array $repositories, int $page, string $words, bool $hasNextPage): RepositoryPageData
    {
        $records = array_map($this->recordOf(...), $repositories);

        return RepositoryPageData::from([
            'repositories' => $records,
            'words' => $words,
            'page' => $page,
            'hasNextPage' => $hasNextPage,
        ]);
    }

    /**
     * @return array{id: string, fullName: string, isPrivate: bool, description: ?string, updatedAt: ?string}
     */
    private function recordOf(GithubRepository $repository): array
    {
        return [
            'id' => $repository->id,
            'fullName' => $repository->fullName,
            'isPrivate' => $repository->isPrivate,
            'description' => $repository->description,
            'updatedAt' => $repository->updatedAt,
        ];
    }

    /**
     * The owner's connected GitHub account.
     *
     * @throws IntegrationNotConnected when the owner connected none
     */
    public function connectedAccountOf(ActorReference $owner): IntegrationAccount
    {
        return IntegrationAccount::findGithubOf($owner) ?? throw IntegrationNotConnected::of(IntegrationProvider::Github);
    }

    private function tokenOf(ActorReference $owner): string
    {
        $account = $this->connectedAccountOf($owner);

        return $this->credentials->open($account->credential_ref, $owner, IntegrationProvider::Github);
    }
}
