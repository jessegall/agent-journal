<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\GitAccountChoice;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\IntegrationGitRelayRequest;
use Domain\Integrations\Http\Requests\IntegrationGitTransferRequest;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use Domain\Integrations\Jobs\RequestRefusedRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\GitAccountReader;
use Domain\Integrations\Support\GitHttpRelay;
use Domain\Integrations\Support\GitLoginReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets Git in an agent's container reach GitHub and other Git servers through the journal, with the accounts its chat opens the repository to.
 * The login is added here, so the container never holds it.
 */
final readonly class RelayGitController
{
    /**
     * The minutes the account that listed a repository's branches stays the only one for the fetch or push after it.
     */
    private const int ACCOUNT_MINUTES = 60;

    public function __construct(
        private GitHttpRelay $relay,
        private GitLoginReader $logins,
        private GitAccountReader $accounts,
        private ChatAccess $access,
        private CurrentActor $current,
        private Repository $cache,
        private Dispatcher $jobs,
    ) {}

    /**
     * Relays Git's discovery request to the server with the first account that reaches the repository, or as anyone when it
     * is public, and keeps that account for the fetch or push that follows. When the server refuses them all, Git gets why.
     */
    public function discover(IntegrationGitRelayRequest $request): Response
    {
        $service = self::serviceOf($request);

        $this->assertServed($request);

        $accounts = $this->accountsFor($request);

        foreach ($this->relayWithFirst($accounts, $request, $service) as $response) {
            return $response;
        }

        $response = $this->relay->relay($request, $service);

        if (self::isRefusal($response)) {
            $this->requestAccess($accounts, $request);

            return self::refusalOf($accounts, $request, $service);
        }

        $this->keepAccount($request, $service, GitHttpRelay::ANYONE);

        return $response;
    }

    /**
     * Relays Git's transfer request to the server while the agent may still use the account that served discovery.
     */
    public function transfer(IntegrationGitTransferRequest $request): Response
    {
        $service = self::serviceOf($request);

        $this->assertServed($request);

        $keptId = $this->cache->get($this->keyOf($request, $service));

        abort_unless(is_string($keptId), 404);

        if ($keptId === GitHttpRelay::ANYONE) {
            return $this->relay->relay($request, $service);
        }

        $account = $this->accountsFor($request)->find($keptId)->getOrCall(static fn (): never => abort(404));

        return $this->relay->relay($request, $service, new Some($this->loginOf($account, $request)));
    }

    /**
     * The server's response to the first account it does not refuse, which is kept for what follows; none when it refuses
     * them all.
     *
     * @param  GitAccountChoice  $accounts
     * @param  RelayGitRequest  $request
     * @param  GitService  $service
     * @return Option<Response>
     */
    private function relayWithFirst(GitAccountChoice $accounts, RelayGitRequest $request, GitService $service): Option
    {
        foreach ($accounts->accounts as $account) {
            foreach ($this->relayWith($account, $request, $service) as $response) {
                $this->keepAccount($request, $service, $account->id);

                return new Some($response);
            }
        }

        return new None();
    }

    /**
     * The server's response to the account; none when it refuses that account, or its token can no longer be read.
     *
     * @param  IntegrationAccount  $account
     * @param  RelayGitRequest  $request
     * @param  GitService  $service
     * @return Option<Response>
     */
    private function relayWith(IntegrationAccount $account, RelayGitRequest $request, GitService $service): Option
    {
        try {
            $response = $this->relay->relay($request, $service, new Some($this->loginOf($account, $request)));
        } catch (IntegrationAccountRefused $refused) {
            report($refused);

            return new None();
        }

        return new Some($response)->filterNot(self::isRefusal(...));
    }

    /**
     * Has the users of the chats that do not open the repository asked to allow it.
     */
    private function requestAccess(GitAccountChoice $accounts, RelayGitRequest $request): void
    {
        if ($accounts->closedInboxIds === []) {
            return;
        }

        $agentId = $request->caller()->actorId;

        $this->jobs->dispatch(
            new RequestRefusedRepository($agentId, $accounts->closedInboxIds, $request->address()->displayName()),
        );
    }

    /**
     * Refuses a server the chats of the turn may not know of, as if there is no such address: Git reaches it by itself.
     */
    private function assertServed(RelayGitRequest $request): void
    {
        abort_unless($this->accounts->serves($request->caller(), $request->address()), 404);
    }

    /**
     * The accounts the agent may use for the repository.
     */
    private function accountsFor(RelayGitRequest $request): GitAccountChoice
    {
        return $this->accounts->accountsFor($request->caller(), $request->address());
    }

    /**
     * What Git signs in with for the account, for the repository of the request.
     */
    private function loginOf(IntegrationAccount $account, RelayGitRequest $request): GitLogin
    {
        $permit = $this->access->permitForRepository($request->caller(), $request->address(), $account->id);

        return $this->logins->loginAt($request->address()->host, $permit);
    }

    /**
     * Keeps the account a list of branches was read with, the only one for the fetch or push after it.
     */
    private function keepAccount(RelayGitRequest $request, GitService $service, string $accountId): void
    {
        $this->cache->put($this->keyOf($request, $service), $accountId, now()->addMinutes(self::ACCOUNT_MINUTES));
    }

    /**
     * What the account is kept under: the agent, the repository, and whether it fetches or pushes.
     */
    private function keyOf(RelayGitRequest $request, GitService $service): string
    {
        $repository = $request->address()->displayName();

        return "integrations.git.{$this->current->actor()->actorId()}.{$repository}.{$service->value}";
    }

    /**
     * Whether Git wants to fetch or to push; not found for anything else.
     */
    private static function serviceOf(RelayGitRequest $request): GitService
    {
        return $request->service()->getOrCall(static fn (): never => abort(404));
    }

    /**
     * Whether the server refuses the login, or hides the repository from it.
     */
    private static function isRefusal(Response $response): bool
    {
        return in_array($response->getStatusCode(), [Response::HTTP_FORBIDDEN, Response::HTTP_NOT_FOUND], true);
    }

    /**
     * Why no account reaches the repository, as plain text, which Git prints.
     */
    private static function refusalOf(
        GitAccountChoice $accounts,
        RelayGitRequest $request,
        GitService $service,
    ): Response {
        $refusal = $accounts->refusal
            ->orElse($accounts->ofProject->map(self::refusalFor(?, $request->address(), $service)))
            ->getOrCall(static fn (): IntegrationAccountRefused => IntegrationAccountRefused::noneReaches(
                $request->address()->displayName(),
            ));

        return new Response($refusal->getMessage()."\n", Response::HTTP_NOT_FOUND, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Why the account of the agent's project does not reach the repository.
     */
    private static function refusalFor(
        IntegrationAccount $account,
        RepositoryAddress $address,
        GitService $service,
    ): IntegrationAccountRefused {
        if ($service->is(GitService::ReceivePack)) {
            return IntegrationAccountRefused::cannotPush($account->shortName(), $address->displayName());
        }

        return IntegrationAccountRefused::cannotRead($account->shortName(), $address->displayName());
    }
}
