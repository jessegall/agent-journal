<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReserveSession;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\AdvisoryLock;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Dtos\SessionOptions;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Sessions\Exceptions\ProfileRetired;
use App\Sessions\Support\StartProfileKey;
use App\Sessions\Support\StartProfilePin;
use Closure;

/**
 * Makes the agent's session with its profile's current revision pinned and that revision's policy frozen, under
 * the agent's lock and its start reservation.
 */
final readonly class ReserveSessionHandler implements CommandHandler
{
    public function __construct(

        private AgentProfileReader $profiles,
        private AdvisoryLock $lock,

    ) {}

    /**
     * Opens a session of the agent on the driver and account, with its profile's current revision pinned and that
     * revision's policy frozen before the session's stack opens, and makes it the agent's current one; a revision that
     * was retired starts nothing.
     *
     * @throws StartRefused
     */
    public function handle(ReserveSessionCommand $command): AgentSession
    {
        $agent = AgentResolver::one($command->agentId)->resolve();

        return $this->reserve($agent, $command->options);
    }

    /**
     * Opens the session with its frozen policy before its stack becomes available.
     */
    private function reserve(Agent $agent, SessionOptions $options): AgentSession
    {
        $key = $agent->profile_key;
        $profile = $this->profileForStart($key);
        $revision = $profile->revision;

        if ($this->profiles->isRevisionRetired($key, $revision)) {
            throw StartRefused::retiredProfileRevision($key, $revision);
        }

        $pin = new StartProfilePin($key, $revision);
        $policy = $profile->start->startPolicyOf($key, $revision);

        return $this->lockForStart($agent, fn (): AgentSession => $this->opened($agent, $options, $pin, $policy));
    }

    private function profileForStart(StartProfileKey $key): ProfileSnapshot
    {
        try {
            return $this->profiles->snapshotFor($key);
        } catch (ProfileRetired $retired) {
            throw StartRefused::forRetiredProfile($retired);
        }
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
        $agentId = $agent->id;

        try {
            AgentResolver::one($agentId)->locked()->resolve()->assertNotRetired();
        } catch (AgentNotAvailable $retired) {
            throw StartRefused::forRetiredAgent($agentId, $retired);
        }

        return $this->lock->lock("agent-start:{$agentId}", $work);
    }

    /**
     * Opens the session with its policy and the projects it works in, and makes it the agent's current one.
     */
    private function opened(Agent $agent, SessionOptions $options, StartProfilePin $pin, StartPolicy $policy): AgentSession
    {
        $session = $agent->createAgentSession($options, $pin);
        $session->createSessionPolicy($policy);

        foreach ($agent->desiredWorkspaces() as $index => $workspace) {
            $session->createSessionProject($workspace, $index === 0);
        }

        $agent->adoptRuntime($session);

        return $session;
    }
}
