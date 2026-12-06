<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReserveSession;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\AdvisoryLock;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\StartProfilePin;
use App\Resolvers\Agents\AgentProjectResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
use App\Sessions\Dtos\SessionOptions;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Sessions\Models\SessionPolicy;
use App\Sessions\Models\SessionProject;
use App\Support\Resolver\Attributes\Resolver;
use Closure;

/**
 * Makes the agent's session with its profile's current revision pinned and that revision's policy frozen, under
 * the agent's lock and its start reservation.
 */
final readonly class ReserveSessionHandler implements CommandHandler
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

    ) {}

    /**
     * Opens a session of the agent on the driver and account, with its profile's current revision pinned and that
     * revision's policy frozen before the session's stack opens, and makes it the agent's current one; a revision that
     * was retired starts nothing.
     *
     * @throws StartRefused
     */
    public function handle(ReserveSessionCommand $command): string
    {
        $agent = AgentResolver::one($command->agentId)->resolve();

        return $this->reserve($agent, $command->options)->id;
    }

    /**
     * Opens the session with its frozen policy before its stack becomes available.
     */
    private function reserve(Agent $agent, SessionOptions $options): AgentSession
    {
        $profile = $this->profile->byKey($agent->profile_key)->one()->resolve();
        $revision = $this->revision->currentFor($profile)->one()->resolve();

        if ($this->retirement->isRetired($profile->key, $revision->revision)->resolve()) {
            throw StartRefused::retiredProfileRevision($profile->key, $revision->revision);
        }

        $pin = new StartProfilePin($profile->key, $revision->revision);
        $policy = $revision->start_policy->startPolicyOf($profile->key, $revision->revision);

        return $this->lockForStart($agent, fn (): AgentSession => $this->opened($agent, $options, $pin, $policy));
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
    private function opened(Agent $agent, SessionOptions $options, StartProfilePin $pin, StartPolicy $policy): AgentSession
    {
        $session = AgentSession::create($agent, $options, $pin);
        SessionPolicy::create($session, $policy);

        foreach ($this->project->desiredWorkspacesFor($agent->id)->resolve() as $index => $workspace) {
            SessionProject::create($session, $workspace, $index === 0);
        }

        $agent->adoptRuntime($session);

        return $session;
    }
}
