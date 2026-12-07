<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Actors\ActorReference;
use App\Projects\Data\RepositoryPageData;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Contracts\GithubCredentialClient;
use Domain\Integrations\Data\GithubRepository;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Enums\GitBodyEncoding;
use Domain\Integrations\Enums\GithubTokenUse;
use Domain\Integrations\Enums\GitRead;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use Illuminate\Http\Client\Response;

/**
 * The repositories the owner's connected GitHub account can read, a page at a time, narrowed to those whose name holds
 * the words searched for; the token is opened only for the request and never leaves this read.
 */
final readonly class GithubRepositoryReader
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

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private IntegrationAccountResolver $account,

        // ----------[ Dependencies ]----------

        private GithubCredentialClient $credentials,

    ) {}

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
        $held = $this->heldOf($owner);

        if ($this->hasBlankSearch($words)) {
            $listed = $this->credentials->repositories($held, $page, self::PAGE_SIZE);

            return $this->pageOf($listed->repositories, $page, $words, $listed->hasNextPage);
        }

        return $this->searchedPage($held, $words);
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
        $repository = $this->credentials->verifyRepository($this->heldOf($owner), $fullName);

        if ($this->hasDifferentRepositoryId($repository, $repositoryId)) {
            throw GithubTokenUse::Kept->refused();
        }

        return $repository;
    }

    /**
     * One Git read of the repository for the owner's clone, run by the credential service with the owner's token.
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
        $held = $this->heldOf($owner);

        return match ($read) {
            GitRead::Advertisement => $this->credentials->advertisement($held, $fullName),
            GitRead::Pack => $this->credentials->uploadPack($held, $fullName, $body, $encoding),
        };
    }

    /**
     * The first page of the repositories whose names hold the words, read from GitHub's pages until enough match or
     * the pages end.
     */
    private function searchedPage(HeldCredentialData $held, string $words): RepositoryPageData
    {
        $matching = [];

        for ($githubPage = 1; $githubPage <= self::SEARCHED_PAGE_LIMIT; $githubPage++) {
            $listed = $this->credentials->repositories($held, $githubPage, self::GITHUB_PAGE_LIMIT);
            $named = array_filter($listed->repositories, fn (GithubRepository $one) => $one->isNamedBy($words));

            $matching = [
                ...$matching,
                ...array_values($named),
            ];

            if ($this->hasEnoughRepositories($listed, $matching)) {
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
        $records = array_map(fn (GithubRepository $repository) => $repository->repository, $repositories);

        return RepositoryPageData::from([
            'repositories' => $records,
            'words' => $words,
            'page' => $page,
            'hasNextPage' => $hasNextPage,
        ]);
    }

    /**
     * The owner's connected GitHub account.
     *
     * @throws IntegrationNotConnected when the owner connected none
     */
    public function connectedAccountOf(ActorReference $owner): IntegrationAccount
    {
        return $this->account->githubFor($owner)->resolveOrThrow(IntegrationNotConnected::of(IntegrationProvider::Github));
    }

    private function heldOf(ActorReference $owner): HeldCredentialData
    {
        return HeldCredentialData::ofAccount($this->connectedAccountOf($owner));
    }

    private function hasDifferentRepositoryId(
        \Domain\Integrations\Data\GithubRepository $repository,
        string $repositoryId,
    ): bool
    {
        return $repository->id !== $repositoryId;
    }

    private function hasBlankSearch(string $words): bool
    {
        return trim($words) === '';
    }

    /** @param  array<array-key, mixed>  $matching */
    private function hasEnoughRepositories(
        \Domain\Integrations\Data\GithubRepositoryPage $listed,
        array $matching,
    ): bool
    {
        return ! $listed->hasNextPage || count($matching) >= self::PAGE_SIZE;
    }
}
