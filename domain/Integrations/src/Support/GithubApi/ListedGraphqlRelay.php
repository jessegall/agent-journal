<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Http\Exceptions\PublicAddressRefused;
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
     * Sends the request with the account that reaches all of it, and checks what comes back.
     */
    private function responseTo(RelayGithubApiRequest $request, ListedGraphqlRequest $graphql): Response
    {
        $account = $this->accountFor($request, $graphql->reach);
        $repositories = $this->repositoriesOf($request, $account, $graphql->reach);

        $this->assertBranches($request->caller(), $account, $graphql->reach->branchOwners, $repositories);

        $permit = $this->permitFor($request->caller(), $account, $repositories);
        $token = $this->credentials->open($permit, RelayGithubApiRequest::API_HOST);
        $response = $this->relay->graphqlResponseTo($request, $token, $graphql->body());

        if ($response->unauthorized()) {
            throw IntegrationAccountRefused::signInAgain($account->shortName());
        }

        $names = array_map(static fn (RepositoryAddress $repository): string => $repository->fullName(), $repositories);
        $text = $response->successful() ? GraphqlResponse::checked($response->body(), $names) : $response->body();

        return GithubApiRelay::responseWith($response, $text);
    }

    /**
     * The account for all the request reaches: one that opens every repository it names, or else the newest that opens
     * those of its ids, or the newest that is on for a request about no repository.
     */
    private function accountFor(RelayGithubApiRequest $request, GraphqlReach $reach): IntegrationAccount
    {
        if ($reach->repositories !== []) {
            return $this->accounts->accountFor($request->caller(), $reach->repositories);
        }

        $accounts = $this->chatAccounts->accountsWithLentOf($request->caller());

        throw_if($accounts === [], IntegrationAccountRefused::notChosen());

        foreach ($accounts as $account) {
            if ($this->reachesAll($request, $account, $reach)) {
                return $account;
            }
        }

        throw IntegrationAccountRefused::recordsNotListed();
    }

    /**
     * Whether the chats open to the account every repository the request reaches.
     */
    private function reachesAll(
        RelayGithubApiRequest $request,
        IntegrationAccount $account,
        GraphqlReach $reach,
    ): bool {
        try {
            $this->repositoriesOf($request, $account, $reach);

            return true;
        } catch (IntegrationAccountRefused) {
            return false;
        }
    }

    /**
     * Every repository the request reaches, by its name or by the id of a record in it, once the chats open all of them to
     * the account.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  IntegrationAccount  $account
     * @param  GraphqlReach  $reach
     * @return list<RepositoryAddress>
     */
    private function repositoriesOf(
        RelayGithubApiRequest $request,
        IntegrationAccount $account,
        GraphqlReach $reach,
    ): array {
        $found = $this->records->repositoriesOf($request, $account, $reach);

        foreach ($found as $repository) {
            if (! $this->accounts->opens($request->caller(), $repository, $account)) {
                throw IntegrationAccountRefused::recordsNotListed();
            }
        }

        return [...$reach->repositories, ...$found];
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
                $this->forks->assertOpens($caller, $account, $repository, $owner);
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
