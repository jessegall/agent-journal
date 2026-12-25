<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\GithubRestRequest;
use Domain\Integrations\Dto\GithubRestRoute;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\GithubRestForm;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\ChatGithubAccountReader;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Support\Carbon;
use stdClass;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passes a request to an address of GitHub's API on for an agent whose chats open some repositories alone. Only a request
 * that is named in the list goes on, and only what is named there comes back.
 */
final readonly class ListedRepositoryRelay
{
    private const string API = 'https://'.RelayGithubApiRequest::API_HOST;

    /**
     * What a search may be given beside its words.
     */
    private const array SEARCH_VALUES = ['advanced_search', 'order', 'page', 'per_page', 'q', 'sort'];

    /**
     * What a file of a release may be given beside its content.
     */
    private const array FILE_VALUES = ['label', 'name'];

    /**
     * The count of requests an agent sees, whatever was requested with the login: other work shows in a true one.
     */
    private const int SHOWN_LIMIT = 5000;

    public function __construct(
        private ListedAccountReader $accounts,
        private ChatGithubAccountReader $chatAccounts,
        private ChatAccess $access,
        private IntegrationSecretReader $credentials,
        private GithubRestExchange $exchange,
        private GithubRestRegistry $registry,
    ) {}

    /**
     * GitHub's response, with what may be shown of it.
     *
     * @param  RelayGithubApiRequest  $request
     * @return Response
     *
     * @throws IntegrationAccountRefused for what the chats do not open, whether it is there or not
     */
    public function relay(RelayGithubApiRequest $request): Response
    {
        if ($request->isUpload()) {
            return $this->relayUpload($request);
        }

        return match ("{$request->method()} {$request->githubPath()}") {
            'GET ' => $this->relayFree(GithubRestRegistry::NOTHING, self::API.'/', $request),
            'GET user' => $this->relayFree(GithubRestRegistry::USER, self::API.'/user', $request),
            'GET rate_limit' => self::countsOfNobody(),
            'GET search/issues' => $this->relaySearch($request),
            default => $this->relayNamed($request),
        };
    }

    /**
     * What GitHub says about no repository, such as whose login it is, with the newest account that is on.
     */
    private function relayFree(string $type, string $address, RelayGithubApiRequest $request): Response
    {
        $accounts = $this->chatAccounts->accountsOf($request->caller());
        $account = $accounts[0] ?? throw IntegrationAccountRefused::notChosen();
        $permit = $this->access->permitForNoRepository($request->caller(), $account->id);

        return $this->send(new GithubRestRequest(new GithubRestRoute($type), 'GET', $address), $account, $permit);
    }

    /**
     * A search among the issues and pull requests of repositories the chats open. Each result has to stand in one of them,
     * whatever the words of the search say.
     */
    private function relaySearch(RelayGithubApiRequest $request): Response
    {
        $refused = IntegrationAccountRefused::unplaced($request->githubPath());

        $values = self::onlyWith(self::SEARCH_VALUES, $request->addressValues());
        $repositories = Option::fromArraysValue($values, 'q')
            ->flatMap(RepositorySearch::repositoriesIn(...))
            ->getOrThrow($refused);

        $account = $this->accounts->accountFor($request->caller(), $repositories);
        $address = self::API.'/search/issues?'.http_build_query($values, encoding_type: PHP_QUERY_RFC3986);
        $route = new GithubRestRoute(GithubRestRegistry::ISSUES);
        $permit = $this->access->permitForRepository($request->caller(), $repositories[0]->fullName(), $account->id);
        $response = $this->send(new GithubRestRequest($route, 'GET', $address), $account, $permit);

        if ($response->isSuccessful()) {
            RepositorySearch::assertStandIn($repositories, json_decode((string) $response->getContent()));
        }

        return $response;
    }

    /**
     * A file for a release of a repository the chats open.
     */
    private function relayUpload(RelayGithubApiRequest $request): Response
    {
        $refused = IntegrationAccountRefused::unplaced($request->githubPath());
        $path = RepositoryPath::in($request->githubPath())->getOrThrow($refused);
        $isRelease = preg_match('#^releases/[1-9]\d*/assets$#D', $path->rest) === 1;

        throw_unless($request->isMethod('POST') && $isRelease, $refused);

        $values = self::onlyWith(self::FILE_VALUES, $request->addressValues());
        $host = RelayGithubApiRequest::UPLOAD_HOST;
        $query = http_build_query($values, encoding_type: PHP_QUERY_RFC3986);
        $account = $this->accounts->accountFor($request->caller(), [$path->address]);

        return $this->send(
            new GithubRestRequest(
                new GithubRestRoute(GithubRestRegistry::ASSET),
                'POST',
                "https://{$host}/repos/{$path->address->fullName()}/{$path->rest}?{$query}",
                new Some($path->address),
                file: new Some($request->sentFile()),
            ),
            $account,
            $this->access->permitForRepository($request->caller(), $path->address->fullName(), $account->id),
        );
    }

    /**
     * A request about one repository that is named in the list.
     */
    private function relayNamed(RelayGithubApiRequest $request): Response
    {
        $refused = IntegrationAccountRefused::unplaced($request->githubPath());
        $path = RepositoryPath::in($request->githubPath())->getOrThrow($refused);
        $route = $this->registry->routeOf($request->method(), $path->rest)->getOrThrow($refused);
        $values = $request->addressValues();

        foreach (array_keys($values) as $name) {
            throw_unless($this->registry->takesQuery($name), IntegrationAccountRefused::unplaced($name));
        }

        $body = $request->isMethod('GET') ? new stdClass() : self::judged($route, $request->bodyValues());
        $account = $this->accounts->accountFor($request->caller(), [$path->address]);
        $rest = self::restOf($request);
        $query = $values === [] ? '' : '?'.http_build_query($values, encoding_type: PHP_QUERY_RFC3986);

        return $this->send(
            new GithubRestRequest(
                $route,
                $request->method(),
                self::API."/repos/{$path->address->fullName()}{$rest}{$query}",
                new Some($path->address),
                $rest,
                self::acceptOf($route, (string) $request->header('Accept')),
                $body,
            ),
            $account,
            $this->access->permitForRepository($request->caller(), $path->address->fullName(), $account->id),
        );
    }

    /**
     * What follows the name of the repository in the address, as it was written.
     */
    private static function restOf(RelayGithubApiRequest $request): string
    {
        $names = array_slice(explode('/', $request->rawPath()), 3);

        return $names === [] ? '' : '/'.implode('/', $names);
    }

    /**
     * The values of a change, each a field the request may hold.
     */
    private static function judged(GithubRestRoute $route, stdClass $values): stdClass
    {
        foreach (get_object_vars($values) as $name => $value) {
            throw_unless($route->holds($name, $value), IntegrationAccountRefused::unplaced($name));
        }

        return $values;
    }

    /**
     * How GitHub is requested to give what the route holds, in words of the journal: as records, unless the command line
     * wants the changes of a pull request, the text of a file, or a file itself.
     */
    private static function acceptOf(GithubRestRoute $route, string $wanted): string
    {
        return match (true) {
            $route->isOf(GithubRestForm::Diff) && str_contains($wanted, 'patch') => 'application/vnd.github.patch',
            $route->isOf(GithubRestForm::Diff) && str_contains($wanted, 'diff') => 'application/vnd.github.diff',
            $route->isOf(GithubRestForm::Raw) && str_contains($wanted, 'raw') => 'application/vnd.github.raw',
            $route->isOf(GithubRestForm::File) && str_contains($wanted, 'octet-stream') => 'application/octet-stream',
            default => GithubRestRequest::RECORDS,
        };
    }

    /**
     * The values, which may have no other names than these.
     *
     * @param  list<string>  $names
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private static function onlyWith(array $names, array $values): array
    {
        foreach (array_diff(array_keys($values), $names) as $name) {
            throw IntegrationAccountRefused::unplaced($name);
        }

        return $values;
    }

    /**
     * Sends the request with the key of the account.
     */
    private function send(GithubRestRequest $request, IntegrationAccount $account, KeyPermit $permit): Response
    {
        $token = $this->credentials->open($permit, RelayGithubApiRequest::API_HOST);
        $response = $this->exchange->responseTo($request, $token);

        if ($response->getStatusCode() === Response::HTTP_UNAUTHORIZED) {
            throw IntegrationAccountRefused::signInAgain($account->shortName());
        }

        return $response;
    }

    /**
     * The counts GitHub gives for a login nobody used yet, without a request to it.
     */
    private static function countsOfNobody(): Response
    {
        $count = [
            'limit' => self::SHOWN_LIMIT,
            'remaining' => self::SHOWN_LIMIT,
            'reset' => Carbon::now()->addHour()->getTimestamp(),
            'used' => 0,
        ];

        return new JsonResponse([
            'resources' => [
                'core' => $count,
                'graphql' => $count,
                'search' => $count,
            ],
            'rate' => $count,
        ]);
    }
}
