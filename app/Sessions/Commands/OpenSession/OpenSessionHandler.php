<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenSession;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\AdvisoryLock;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverKey;
use App\Profiles\StartProfilePin;
use App\Resolvers\Agents\AgentProjectResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Sessions\Models\SessionPolicy;
use App\Sessions\Models\SessionProject;
use App\Sessions\States\Support\SessionStateLifecycle;
use App\Support\Resolver\Attributes\Resolver;
use Closure;

/**
 * Opens the agent's session with its profile's current revision pinned and that revision's policy frozen, under the
 * agent's lock and its start reservation.
 */
final readonly class OpenSessionHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        #[Resolver]
        private ProfileRevisionResolver $revision,

        #[Resolver]
        private ProfileRevisionRetirementResolver $retirement,

        #[Resolver]
        private AgentProjectResolver $project,

        // ----------[ Dependencies ]----------

        private AdvisoryLock $lock,
        private SessionStateLifecycle $states,

    ) {}

    /**
     * Opens a session of the agent on the driver and account, with its profile's current revision pinned and that
     * revision's policy frozen before the session's stack opens, and makes it the agent's current one; a revision that
     * was retired starts nothing.
     *
     * @throws StartRefused
     */
    public function handle(OpenSessionCommand $command): string
    {
        $agent = AgentResolver::one($command->agentId)->resolve();
        $driver = $command->driver;
        $accountId = $command->accountId;
        $model = $command->model;
        $effort = $command->effort;

        $session = $this->reserve($agent, $driver, $accountId, $model, $effort);
        $this->states->open($session->target);

        return $session->id;
    }

    /**
     * Opens the session with its frozen policy before its stack becomes available.
     */
    private function reserve(Agent $agent, DriverKey $driver, string $accountId, string $model, string $effort): AgentSession
    {
        $profile = $this->profile->byKey($agent->profile_key)->one()->resolve();
        $revision = $this->revision->currentFor($profile)->one()->resolve();

        if ($this->retirement->isRetired($profile->key, $revision->revision)->resolve()) {
            throw StartRefused::retiredProfileRevision($profile->key, $revision->revision);
        }
        $pin = new StartProfilePin($profile->key, $revision->revision);
        $policy = $revision->start_policy->startPolicyOf($profile->key, $revision->revision);

        return $this->lockForStart($agent, fn (): AgentSession => $this->opened($agent, $driver, $accountId, $model, $effort, $pin, $policy));
    }

    /**
     * Holds the lifecycle lock and the start reservation until the transaction ends.
     * The lifecycle lock refuses a retired agent and makes retirement wait for the start.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function lockForStart(Agent $agent, Closure $work): mixed
    {
        try {
            AgentResolver::locking()->one($agent->id)->resolve()->refuseRetired();
        } catch (AgentNotAvailable $retired) {
            throw StartRefused::forRetiredAgent($agent->id, $retired);
        }

        return $this->lock->lock("agent-start:{$agent->id}", $work);
    }

    /**
     * Opens the session with its policy and the projects it works in, and makes it the agent's current one.
     */
    private function opened(Agent $agent, DriverKey $driver, string $accountId, string $model, string $effort, StartProfilePin $pin, StartPolicy $policy): AgentSession
    {
        $session = AgentSession::create($agent, $driver, $accountId, $model, $effort, $pin);
        SessionPolicy::create($session, $policy);

        foreach ($this->project->desiredWorkspacesFor($agent->id)->resolve() as $index => $workspace) {
            SessionProject::create($session, $workspace, $index === 0);
        }
        $agent->adoptRuntime($session);

        return $session;
    }
}
