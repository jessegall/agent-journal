<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\AgentStartDriver;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\ObservedInRun;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;
use Generator;
use Override;

/**
 * Hands work to a child agent a driver started itself, which runs inside that driver: the journal never starts it a
 * second time in a place of its own. What waits for it comes with its next tool.
 */
final readonly class NativeAgentRunner implements AgentRunner, AgentStartDriver
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claims(string $actorId): bool
    {
        return Agent::query()->forActorId($actorId)->option()
            ->filter(static fn (Agent $agent): bool => $agent->isNative())
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claimedAmong(array $actorIds): array
    {
        return Agent::query()->forActorIds($actorIds)->native()->textsOf('actor_id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function aboutToStartAmong(array $actorIds): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canRestart(string $actorId): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canRestartNow(string $actorId): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     *
     * The driver that started it runs it, so the journal holds no program of it.
     */
    #[Override]
    public function endLateStart(string $actorId, string $reason): void {}

    /**
     * {@inheritDoc}
     *
     * News comes with its next tool, so no start of it is shown.
     */
    #[Override]
    public function takesUp(string $actorId): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(AgentPlace $place): bool
    {
        return $place instanceof ObservedInRun;
    }

    /**
     * {@inheritDoc}
     *
     * It runs on the account of its host, so there is none to choose.
     */
    #[Override]
    public function accountsOn(AgentStartRequest $request, AccountProvider $provider): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     *
     * The program that says its host started it, on the account of that host; refused for anyone but the host.
     */
    #[Override]
    public function prepare(AgentStartRequest $request): PreparedAgentStart
    {
        $place = $request->place;
        $host = $request->host->getOrThrow(AgentRefused::startChanged());

        if (! $place instanceof ObservedInRun || $host->actorId !== $request->actor->actorId()) {
            throw AgentRefused::startChanged();
        }

        $provider = $host->driver::provider();

        return new PreparedAgentStart(new $provider()->nativeDriver(), $host->accountId, new Some($place));
    }

    /**
     * {@inheritDoc}
     *
     * Its program runs already, so there is nothing to hand over.
     */
    #[Override]
    public function start(PreparedAgentStart $plan, StartedAgent $subject): Generator
    {
        yield from [];

        return $subject;
    }

    /**
     * {@inheritDoc}
     *
     * What is held for it comes with its next tool, so there is nothing to do.
     */
    #[Override]
    public function deliver(AgentNotice $notice): Option
    {
        return new None();
    }
}
