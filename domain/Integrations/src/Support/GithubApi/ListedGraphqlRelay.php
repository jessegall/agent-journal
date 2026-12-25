<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\GraphqlReach;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\ChatGithubAccountReader;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Http\Client\ConnectionException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passes a GraphQL request on to GitHub for an agent whose chats open some repositories alone, once all it reaches stands
 * in those.
 */
final readonly class ListedGraphqlRelay
{
    public function __construct(
        private ListedAccountReader $accounts,
        private ChatGithubAccountReader $chatAccounts,
        private RecordRepositoryReader $records,
        private ForkReader $forks,
        private ChatAccess $access,
        private IntegrationSecretReader $credentials,
        private GithubApiRelay $relay,
        private GraphqlTypeRegistry $types,
    ) {}

    /**
     * GitHub's response, without anything of another repository.
     *
     * @param  RelayGithubApiRequest  $request
     * @return Response
     *
     * @throws IntegrationAccountRefused for what the chats do not open, whether it is there or not
     */
    public function relay(RelayGithubApiRequest $request): Response
    {
        $graphql = ListedGraphqlRequest::read($request, $this->types);

        try {
            return $this->responseTo($request, $graphql);
        } catch (ConnectionException|PublicAddressRefused) {
            return new Response(status: Response::HTTP_BAD_GATEWAY);
        }
    }

    /**
     * GitHub's response with the first account that reaches all of the request.
     */
    private function responseTo(RelayGithubApiRequest $request, ListedGraphqlRequest $graphql): Response
    {
        foreach ($this->accountsFor($request->caller(), $graphql->reach) as $account) {
            foreach ($this->repositoriesOf($request, $account, $graphql->reach) as $repositories) {
                return $this->send($request, $graphql, $account, $repositories);
            }
        }

        throw IntegrationAccountRefused::recordsNotListed();
    }

    /**
     * Sends the request with the account, and checks what comes back.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  ListedGraphqlRequest  $graphql
     * @param  IntegrationAccount  $account
     * @param  list<RepositoryAddress>  $repositories
     * @return Response
     */
    private function send(
        RelayGithubApiRequest $request,
        ListedGraphqlRequest $graphql,
        IntegrationAccount $account,
        array $repositories,
    ): Response {
        $this->assertBranches($request->caller(), $account, $graphql->reach->branchOwners, $repositories);

        $permit = $this->permitFor($request->caller(), $account, $repositories);
        $token = $this->credentials->open($permit, RelayGithubApiRequest::API_HOST);
        $response = $this->relay->graphqlResponseTo($request, $token, $graphql->body());

        if ($response->unauthorized()) {
            throw IntegrationAccountRefused::signInAgain($account->shortName());
        }

        if (! $response->successful()) {
            return GithubApiRelay::responseWith($response, $response->body());
        }

        $names = array_map(
            static fn (RepositoryAddress $repository): string => $repository->fullName(),
            $repositories,
        );

        $shown = MovedRecordReader::withoutMoved($response->body(), $graphql->operation, $names);

        return GithubApiRelay::responseWith($response, GraphqlResponse::checked($shown, $names));
    }

    /**
     * The accounts to try: the one that opens every repository the request names, or else all that are on in the turn.
     *
     * @param  ContainerCaller  $caller
     * @param  GraphqlReach  $reach
     * @return non-empty-list<IntegrationAccount>
     *
     * @throws IntegrationAccountRefused when there is none
     */
    private function accountsFor(ContainerCaller $caller, GraphqlReach $reach): array
    {
        if ($reach->repositories !== []) {
            return [$this->accounts->accountFor($caller, $reach->repositories)];
        }

        $accounts = $this->chatAccounts->accountsWithLentOf($caller);

        if ($accounts === []) {
            throw IntegrationAccountRefused::notChosen();
        }

        return $accounts;
    }

    /**
     * Every repository the request reaches, by its name or by the id of a record in it; none when the chats do not open
     * one of them to the account.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  IntegrationAccount  $account
     * @param  GraphqlReach  $reach
     * @return Option<list<RepositoryAddress>>
     */
    private function repositoriesOf(
        RelayGithubApiRequest $request,
        IntegrationAccount $account,
        GraphqlReach $reach,
    ): Option {
        $opens = $this->accounts->opens($request->caller(), ?, $account->id);

        return $this->records->repositoriesOf($request, $account->id, $reach)
            ->filter(array_all(?, $opens))
            ->map(static fn (array $found): array => [...$reach->repositories, ...$found]);
    }

    /**
     * Refuses a branch that is named with an owner whose repository the chats do not open.
     *
     * @param  ContainerCaller  $caller
     * @param  IntegrationAccount  $account
     * @param  list<string>  $branchOwners
     * @param  list<RepositoryAddress>  $repositories
     */
    private function assertBranches(
        ContainerCaller $caller,
        IntegrationAccount $account,
        array $branchOwners,
        array $repositories,
    ): void {
        foreach ($branchOwners as $owner) {
            foreach ($repositories as $repository) {
                $this->forks->assertOpens($caller, $account->id, $repository, $owner);
            }
        }
    }

    /**
     * The permit for the account and the first of the repositories, or for a request about none.
     *
     * @param  ContainerCaller  $caller
     * @param  IntegrationAccount  $account
     * @param  list<RepositoryAddress>  $repositories
     * @return KeyPermit
     */
    private function permitFor(ContainerCaller $caller, IntegrationAccount $account, array $repositories): KeyPermit
    {
        if ($repositories === []) {
            return $this->access->permitForNoRepository($caller, $account->id);
        }

        return $this->access->permitForRepository($caller, $repositories[0]->fullName(), $account->id);
    }
}
