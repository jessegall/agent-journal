<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\ChatGithubAccountReader;
use Domain\Integrations\Support\IntegrationSecretReader;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passes a request to an address of GitHub's API on for an agent whose chats open some repositories alone. Nothing of
 * another repository comes back.
 */
final readonly class ListedRepositoryRelay
{
    /**
     * What may be searched, with the repositories in the words.
     */
    private const array SEARCHES = ['search/issues', 'search/commits', 'search/code'];

    public function __construct(
        private ListedAccountReader $accounts,
        private ChatGithubAccountReader $chatAccounts,
        private ForkReader $forks,
        private ChatAccess $access,
        private IntegrationSecretReader $credentials,
        private GithubApiRelay $relay,
    ) {}

    /**
     * GitHub's response, with the names of repositories in the links to its next pages.
     *
     * @param  RelayGithubApiRequest  $request
     * @return Response
     *
     * @throws IntegrationAccountRefused for what the chats do not open, whether it is there or not
     */
    public function relay(RelayGithubApiRequest $request): Response
    {
        $address = $request->githubPath();

        if ($request->isReading() && RepositoryPath::isFree($address)) {
            return $this->relayFree($request);
        }

        if ($request->isReading() && in_array($address, self::SEARCHES, true)) {
            return $this->relaySearch($request);
        }

        $path = RepositoryPath::in($address)->getOrThrow(IntegrationAccountRefused::unplaced($address));

        return $this->relayOf($path, $request);
    }

    /**
     * What GitHub says about no repository, such as whose login it is, with the newest account that is on.
     */
    private function relayFree(RelayGithubApiRequest $request): Response
    {
        $accounts = $this->chatAccounts->accountsOf($request->caller());
        $account = $accounts[0] ?? throw IntegrationAccountRefused::notChosen();
        $permit = $this->access->permitForNoRepository($request->caller(), $account->id);
        $token = $this->credentials->open($permit, RelayGithubApiRequest::API_HOST);

        return self::accepted($this->relay->relay($request, $token), $account);
    }

    /**
     * What a search finds that is held to repositories the chats open.
     */
    private function relaySearch(RelayGithubApiRequest $request): Response
    {
        $repositories = $request->searchedWords()
            ->flatMap(RepositorySearch::repositoriesIn(...))
            ->getOrThrow(IntegrationAccountRefused::unplaced($request->githubPath()));

        $account = $this->accounts->accountFor($request->caller(), $repositories);

        return self::accepted($this->send($request, $account, $repositories[0]), $account);
    }

    /**
     * What GitHub says about one repository.
     */
    private function relayOf(RepositoryPath $path, RelayGithubApiRequest $request): Response
    {
        $values = $request->isReading() || $request->isUpload() ? [] : $request->changedValues();
        $isWithin = $request->isReading() ? $path->isReadable() : $path->isWritableWith($values);

        throw_unless($isWithin, IntegrationAccountRefused::unplaced($request->githubPath()));

        $account = $this->accounts->accountFor($request->caller(), [$path->address]);

        foreach (RepositoryPath::branchOwnerIn($values) as $owner) {
            $this->forks->assertOpens($request->caller(), $account, $path->address, $owner);
        }

        $response = $this->send($request, $account, $path->address);

        return self::withNamedLinks(self::accepted($response, $account), $path->address);
    }

    /**
     * Sends the request with the account, held to the repository when GitHub sends it on.
     */
    private function send(
        RelayGithubApiRequest $request,
        IntegrationAccount $account,
        RepositoryAddress $repository,
    ): Response {
        $permit = $this->access->permitForRepository($request->caller(), $repository->fullName(), $account->id);
        $token = $this->credentials->open($permit, RelayGithubApiRequest::API_HOST);

        return $this->relay->relay($request, $token, new Some($repository));
    }

    /**
     * The response, unless GitHub no longer takes the login of the account.
     */
    private static function accepted(Response $response, IntegrationAccount $account): Response
    {
        if ($response->getStatusCode() === Response::HTTP_UNAUTHORIZED) {
            throw IntegrationAccountRefused::signInAgain($account->shortName());
        }

        return $response;
    }

    /**
     * The response whose links to the next pages name the repository, which GitHub links by its number.
     */
    private static function withNamedLinks(Response $response, RepositoryAddress $address): Response
    {
        foreach (Option::fromValue($response->headers->get('Link')) as $links) {
            $host = RelayGithubApiRequest::API_HOST;
            $numbered = '#https://'.preg_quote($host, '#').'/repositories/\d+#';
            $named = "https://{$host}/repos/{$address->fullName()}";

            $response->headers->set('Link', (string) preg_replace($numbered, $named, $links));
        }

        return $response;
    }
}
