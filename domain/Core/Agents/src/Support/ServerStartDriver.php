<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentStartDriver;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Generator;
use Override;

/**
 * Starts agents in the containers of the journal's own server.
 */
final readonly class ServerStartDriver implements AgentStartDriver
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private AccountsApi $accounts,
        private AgentAccountAccess $access,
        private InboxesApi $inboxes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(AgentPlace $place): bool
    {
        return $place instanceof OnServer;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountsOn(AgentStartRequest $request, AccountProvider $provider): array
    {
        return $this->access->accountsFor($request->actor->actorId(), $provider)
            ->map(static fn (Account $account): AccountContract => $account->asResource())
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(AgentStartRequest $request): PreparedAgentStart
    {
        if ($request->data instanceof NewAgentData) {
            return $this->prepareNew($request, $request->data);
        }

        if ($request->data instanceof ResumeAgentData) {
            return $this->prepareTurn($request, $request->data);
        }

        throw AgentRefused::placeUnavailable();
    }

    /**
     * {@inheritDoc}
     *
     * A new agent waits here for its first message. One that goes on is on its turn already, so its caller runs that.
     */
    #[Override]
    public function start(PreparedAgentStart $plan, StartedAgent $subject): Generator
    {
        yield from [];

        if ($subject->opened->isDefined()) {
            return $subject;
        }

        return $subject->withTurn();
    }

    /**
     * The provider's own program for its containers, on the account chosen or the newest one on offer.
     */
    private function prepareNew(AgentStartRequest $request, NewAgentData $data): PreparedAgentStart
    {
        $provider = $this->providers->of($data->provider);
        $accountId = $data->accountId->getOrCall(fn (): string => $this->offeredAccountId($request->actor, $provider));

        $this->assertHeld($accountId);

        return new PreparedAgentStart($provider->agentDriver(), $accountId);
    }

    /**
     * The program and the account the agent has; refused for anyone but the agent itself in an inbox of its own, and for
     * an agent that works somewhere else.
     */
    private function prepareTurn(AgentStartRequest $request, ResumeAgentData $data): PreparedAgentStart
    {
        $agent = $request->existing->get();
        $isItself = $agent->actorId === $request->actor->actorId();

        if (! $isItself || $agent->isNative || ! $agent->worksInAgentContainer) {
            throw AgentRefused::placeUnavailable();
        }

        if (! $this->inboxes->exists(InboxFilters::forActor($request->actor)->only($data->inboxId))) {
            throw AgentRefused::startChanged();
        }

        return new PreparedAgentStart($agent->driver, $agent->accountId);
    }

    /**
     * The newest account of the provider the actor may start an agent on.
     */
    private function offeredAccountId(Actor $actor, AccountProvider $provider): string
    {
        foreach ($this->access->usableAccounts($actor->actorId(), $provider)->option() as $account) {
            return $account->id;
        }

        throw AgentRefused::withoutAccount($provider->label());
    }

    /**
     * Refuses a login on the user's own machine, which no container can use.
     */
    private function assertHeld(string $accountId): void
    {
        $isLocal = $this->accounts->findById($accountId)
            ->filter(static fn (AccountContract $account): bool => $account->isLocal)
            ->isDefined();

        if ($isLocal) {
            throw AgentRefused::placeUnavailable();
        }
    }
}
