<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\AdvisoryLock;
use App\Drivers\DriverKey;
use App\Profiles\Models\Profile;
use App\Profiles\StartProfilePin;
use App\Resolvers\Agents\AgentProjectResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Exceptions\AgentBusy;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Sessions\Models\SessionPolicy;
use App\Sessions\Models\SessionProject;
use App\Sessions\States\Support\SessionStateLifecycle;
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Starts and ends agent sessions under the agent's lifecycle lock.
 */
final readonly class AgentSessionService
{
    public function __construct(
        private AgentLockService $lifecycle,
        private AdvisoryLock $lock,
        private SessionStateLifecycle $states,
        #[Resolver]
        private ProfileResolver $profileResolver,
        #[Resolver]
        private ProfileRevisionResolver $profileRevisionResolver,
        #[Resolver]
        private ProfileRevisionRetirementResolver $profileRevisionRetirementResolver,
        #[Resolver]
        private AgentProjectResolver $agentProjectResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * Holds the lifecycle lock and the start reservation until the transaction ends.
     * The lifecycle lock refuses a retired agent and makes retirement wait for the start.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function lockForStart(Agent $agent, Closure $work): mixed
    {
        try {
            $this->lifecycle->lockShared($agent->id);
        } catch (AgentNotAvailable $retired) {
            throw StartRefused::forRetiredAgent($agent->id, $retired);
        }

        return $this->lock->lock("agent-start:{$agent->id}", $work);
    }

    public function holdChangeLock(string $agentId): void
    {
        $this->lock->lock("agent-change:{$agentId}", static fn () => null);
    }

    /**
     * Reserves the agent's next start and refuses it when the agent already runs a session.
     *
     * @throws StartRefused
     * @throws AgentBusy
     */
    public function reserveStart(Agent $agent): void
    {
        $isRunning = $this->lockForStart($agent, fn () => $this->agentSessionResolver->hasRunningFor($agent->id)->resolve());

        if ($isRunning) {
            throw AgentBusy::forAgent($agent->id);
        }
    }

    /**
     * Opens a session of the agent on the driver and account, with its profile's current revision pinned and that
     * revision's policy frozen before the session's stack opens, and makes it the agent's current one; a revision that
     * was retired starts nothing.
     *
     * @throws StartRefused
     */
    public function start(
        Agent $agent,
        DriverKey $driver,
        string $accountId,
        string $model,
        string $effort,
    ): AgentSession {
        $session = $this->reserve($agent, $driver, $accountId, $model, $effort);
        $this->states->open($session->target);

        return $session;
    }

    /**
     * Opens the session with its frozen policy before its stack becomes available.
     */
    public function reserve(
        Agent $agent,
        DriverKey $driver,
        string $accountId,
        string $model,
        string $effort,
    ): AgentSession {
        $profile = $this->profileResolver->byKey($agent->profile_key)->one()->resolve();
        $revision = $this->profileRevisionResolver->currentFor($profile)->one()->resolve();

        if ($this->profileRevisionRetirementResolver->isRetired($profile->key, $revision->revision)->resolve()) {
            throw StartRefused::retiredProfileRevision($profile->key, $revision->revision);
        }

        $pin = new StartProfilePin($profile->key, $revision->revision);
        $policy = $revision->start_policy->startPolicyOf($profile->key, $revision->revision);

        return $this->lockForStart(
            $agent,
            fn (): AgentSession => $this->opened($agent, $driver, $accountId, $model, $effort, $pin, $policy),
        );
    }

    public function end(AgentSession $session): void
    {
        $this->states->close($session->target);
        $session->endAt(CarbonImmutable::now());
    }

    /**
     * Opens the session with its policy and the projects it works in, and makes it the agent's current one.
     */
    private function opened(
        Agent $agent,
        DriverKey $driver,
        string $accountId,
        string $model,
        string $effort,
        StartProfilePin $pin,
        StartPolicy $policy,
    ): AgentSession {
        $session = AgentSession::create($agent, $driver, $accountId, $model, $effort, $pin);
        SessionPolicy::create($session, $policy);

        foreach ($this->agentProjectResolver->desiredWorkspacesFor($agent->id)->resolve() as $index => $workspace) {
            SessionProject::create($session, $workspace, $index === 0);
        }

        $agent->adoptRuntime($session);

        return $session;
    }
}
