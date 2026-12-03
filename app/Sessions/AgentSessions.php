<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentProjectGrant;
use App\Agents\Models\AgentSession;
use App\Bus\AdvisoryLock;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Profiles\StartProfilePin;
use App\Sessions\Data\FrozenWorkspace;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Dtos\SubagentJobBinding;
use App\Sessions\Exceptions\AgentBusy;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Sessions\Models\SessionPolicy;
use App\Support\Lifecycle\AgentLocks;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Starts and ends agent sessions. A start takes the agent's exclusive start reservation before its shared lifecycle
 * lock so another start waits without locking the agent row.
 */
final readonly class AgentSessions
{
    public function __construct(private AgentLocks $lifecycle, private AdvisoryLock $lock) {}

    /**
     * Holds the start reservation, then the shared lifecycle lock, until the transaction ends.
     * The lifecycle lock refuses a retired agent and makes retirement wait for the start.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function lockForStart(Agent $agent, Closure $work): mixed
    {
        return $this->lock->lock("agent-start:{$agent->id}", function () use ($agent, $work): mixed {
            try {
                $this->lifecycle->lockShared($agent->id);
            } catch (AgentNotAvailable $retired) {
                throw StartRefused::forRetiredAgent($agent->id, $retired);
            }

            return $work();
        });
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
        $isRunning = $this->lockForStart($agent, fn () => AgentSession::query()->runningFor($agent->id)->exists());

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
        string $driver,
        string $accountId,
        string $model,
        string $effort,
        SubagentJobBinding|null $jobBinding = null,
    ): AgentSession {
        $profile = Profile::findByKey(ProfileKey::fromString($agent->profile_key));
        $revision = ProfileRevision::findCurrentOf($profile);

        if (ProfileRevisionRetirement::isRetired($profile->key, $revision->revision)) {
            throw StartRefused::retiredProfileRevision($profile->key, $revision->revision);
        }

        $pin = new StartProfilePin($profile->key, $revision->revision);
        $policy = $revision->start_policy->freeze($profile->key, $revision->revision);

        return $this->lockForStart(
            $agent,
            fn (): AgentSession => $this->opened($agent, $driver, $accountId, $model, $effort, $pin, $policy, $jobBinding),
        );
    }

    public function end(AgentSession $session): void
    {
        $session->endAt(CarbonImmutable::now());
    }

    /**
     * Opens the session, freezes its workspace and policy beside it, and makes it the agent's current one.
     */
    private function opened(
        Agent $agent,
        string $driver,
        string $accountId,
        string $model,
        string $effort,
        StartProfilePin $pin,
        StartPolicy $policy,
        SubagentJobBinding|null $jobBinding,
    ): AgentSession {
        $session = AgentSession::create($agent, $driver, $accountId, $model, $effort, $pin, $jobBinding);

        $workspace = FrozenWorkspace::ofAgent($agent);
        $grants = AgentProjectGrant::resolveFrozenOfAgent($agent);

        SessionPolicy::create(
            $session,
            $workspace,
            $policy,
            $agent->project_revision,
            $grants,
        );

        $agent->adoptRuntime($session);

        return $session;
    }
}
