<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Http\Requests\IntegrationGitRelayRequest;
use Domain\Integrations\Http\Requests\IntegrationGitTransferRequest;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GitHttpRelay;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Contracts\Cache\Repository;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets Git in an agent's container reach GitHub through the journal, with the connected GitHub account of someone the
 * agent shares a chat with. The login is added here, so the container never holds it.
 */
final readonly class RelayGitController
{
    /**
     * The minutes the account that listed a repository's branches stays the only one for the fetch or push after it.
     */
    private const int ACCOUNT_MINUTES = 60;

    public function __construct(
        private GitHttpRelay $relay,
        private IntegrationSecretReader $credentials,
        private IntegrationRegistry $services,
        private CurrentActor $current,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private Repository $cache,
    ) {}

    /**
     * Relays Git's discovery request to GitHub.
     */
    public function discover(IntegrationGitRelayRequest $request): Response
    {
        return $this->relay($request);
    }

    /**
     * Relays Git's transfer request to GitHub.
     */
    public function transfer(IntegrationGitTransferRequest $request): Response
    {
        return $this->relay($request);
    }

    /**
     * GitHub's answer while the caller still uses the account that served discovery.
     */
    private function relay(RelayGitRequest $request): Response
    {
        $service = $request->service()->getOrCall(static fn (): never => abort(404));
        $agent = $this->current->actor();
        $account = $this->connectedAccountNear($agent);

        $this->keepAccount($request, $agent, $account);

        $token = $account->map(
            fn (IntegrationAccount $found): string => $this->credentials->open(
                $found->githubReference(),
                $found->secretOwner(),
            ),
        );

        return $this->relay->relay($request, $service, $token);
    }

    /**
     * Keeps the account a list of branches was read with, and refuses the fetch or push after it with any other.
     *
     * @param  RelayGitRequest  $request
     * @param  Actor  $agent
     * @param  Option<IntegrationAccount>  $account
     */
    private function keepAccount(RelayGitRequest $request, Actor $agent, Option $account = new None()): void
    {
        $key = "integrations.git.{$agent->actorId()}.{$request->repository()}";

        $accountId = $account->map(
            static fn (IntegrationAccount $found): string => $found->id,
        )->getOrElse(GitHttpRelay::ANYONE);

        if ($request->isDiscovery()) {
            $this->cache->put($key, $accountId, now()->addMinutes(self::ACCOUNT_MINUTES));

            return;
        }

        abort_unless($this->cache->get($key) === $accountId, 404);
    }

    /**
     * The connected GitHub account of someone who shares a chat with the agent.
     *
     * @param  Actor  $agent
     * @return Option<IntegrationAccount>
     */
    private function connectedAccountNear(Actor $agent): Option
    {
        return $this->services->find(IntegrationManifestData::GITHUB)->flatMap($this->accountNear($agent, ?));
    }

    /**
     * The newest approved account of the service whose user shares a chat with the agent.
     *
     * @param  Actor  $agent
     * @param  IntegrationManifestData  $service
     * @return Option<IntegrationAccount>
     */
    private function accountNear(Actor $agent, IntegrationManifestData $service): Option
    {
        $accounts = IntegrationAccount::query()->approvedFor($service)->newestNumberFirst()->get();

        return Option::fromValue($accounts->first($this->shareChat($agent, ?)));
    }

    /**
     * Whether the agent is in a chat with the user the account belongs to.
     */
    private function shareChat(Actor $agent, IntegrationAccount $account): bool
    {
        $filters = InboxFilters::forActor($agent)->alsoWith($this->actors->actorOf($account->actor_id))->limit(1);

        return $this->inboxes->findMany($filters)->isNotEmpty();
    }
}
